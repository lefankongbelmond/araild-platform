<?php

namespace App\Services\Tenant;

use App\Models\Tenant\BodyMandate;
use App\Models\Tenant\GovernanceBody;
use App\Models\Tenant\GovernanceMeeting;
use App\Models\Tenant\Member;
use App\Models\Tenant\OfficialDocument;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Vie institutionnelle et documents officiels de la mutuelle (écosystème, phase 3, lot P2 — 2026-12-11).
 *
 * Règles :
 *  - un mandat a une date de début, une échéance facultative et se clôt par une date de fin effective
 *    (jamais supprimé : l'historique des organes est conservé) ; un mandat dont l'échéance est passée
 *    sans clôture est signalé ;
 *  - une réunion est prévue (date, lieu, ordre du jour), puis TENUE (présents, quorum requis, décisions,
 *    procès-verbal PDF facultatif) seulement à partir de sa date, ou ANNULÉE avec un motif ;
 *  - un document officiel est un vrai PDF (10 Mo au plus) ; une nouvelle version archive la précédente,
 *    rien n'est supprimé ;
 *  - fichiers sur le disque privé « local » de la mutuelle, téléchargement forcé et isolé (CSP sandbox).
 */
class GovernanceService
{
    public const MAX_KB = 10240;

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('governance_bodies') && Schema::hasTable('official_documents');
        } catch (\Throwable) {
            return false;
        }
    }

    public function addMandate(GovernanceBody $body, array $d): BodyMandate
    {
        $start = Carbon::parse($d['started_on']);
        $ends = ! empty($d['ends_on']) ? Carbon::parse($d['ends_on']) : null;
        if ($ends && $ends->lte($start)) {
            throw new AccountingRefusal(__('L’échéance du mandat doit être postérieure à son début.'));
        }
        $memberId = null;
        if (! empty($d['member_code'])) {
            $memberId = Member::where('member_code', trim($d['member_code']))->value('id');
            if (! $memberId) {
                throw new AccountingRefusal(__('Aucun adhérent ne porte le code :code.', ['code' => trim($d['member_code'])]));
            }
        }

        return BodyMandate::create(['governance_body_id' => $body->id, 'person_name' => trim($d['person_name']), 'member_id' => $memberId,
            'role' => $d['role'], 'started_on' => $start->toDateString(), 'ends_on' => $ends?->toDateString()]);
    }

    public function endMandate(BodyMandate $m, string $endedOn, ?string $note): void
    {
        if (! $m->isCurrent()) {
            throw new AccountingRefusal(__('Ce mandat est déjà clos.'));
        }
        $end = Carbon::parse($endedOn);
        if ($end->lt($m->started_on)) {
            throw new AccountingRefusal(__('La fin du mandat ne peut pas précéder son début.'));
        }
        $m->update(['ended_on' => $end->toDateString(), 'end_note' => $note ? mb_substr(trim($note), 0, 300) : null]);
    }

    public function planMeeting(GovernanceBody $body, array $d, User $by): GovernanceMeeting
    {
        $m = GovernanceMeeting::create(['governance_body_id' => $body->id, 'kind' => $d['kind'], 'scheduled_at' => Carbon::parse($d['scheduled_at']),
            'place' => $d['place'] ?? null, 'agenda' => trim($d['agenda']), 'status' => 'planned', 'created_by' => $by->id]);
        $m->update(['reference' => 'REU-' . $m->scheduled_at->format('Y') . '-' . str_pad((string) $m->id, 4, '0', STR_PAD_LEFT)]);

        return $m;
    }

    public function recordHeld(GovernanceMeeting $m, array $d, ?UploadedFile $minutes, User $by): void
    {
        DB::transaction(function () use ($m, $d, $minutes, $by) {
            $fresh = GovernanceMeeting::whereKey($m->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status === 'cancelled') {
                throw new AccountingRefusal(__('Cette réunion a été annulée.'));
            }
            if ($fresh->scheduled_at->startOfDay()->gt(now())) {
                throw new AccountingRefusal(__('Une réunion ne peut être déclarée tenue qu’à partir de sa date.'));
            }
            $path = $minutes ? $this->storePdf($minutes, 'governance/' . now()->format('Y')) : null;
            $old = $fresh->minutes_path;
            $fresh->update(['status' => 'held', 'attendees_count' => (int) $d['attendees_count'],
                'quorum_required' => ($d['quorum_required'] ?? null) !== null && $d['quorum_required'] !== '' ? (int) $d['quorum_required'] : null,
                'decisions' => trim((string) ($d['decisions'] ?? '')) ?: null, 'minutes_path' => $path ?? $old,
                'recorded_by' => $by->id, 'recorded_at' => now()]);
            if ($path && $old && $old !== $path) {
                Storage::disk('local')->delete($old);
            }
        });
    }

    public function cancelMeeting(GovernanceMeeting $m, string $note): void
    {
        if ($m->status !== 'planned') {
            throw new AccountingRefusal(__('Seule une réunion prévue peut être annulée.'));
        }
        if (mb_strlen(trim($note)) < 5) {
            throw new AccountingRefusal(__('Indiquez le motif (5 caractères au moins).'));
        }
        $m->update(['status' => 'cancelled', 'cancel_note' => mb_substr(trim($note), 0, 300)]);
    }

    /** Nouveau document, ou nouvelle version d'un document courant (l'ancienne est archivée). */
    public function storeDocument(array $d, UploadedFile $file, User $by, ?OfficialDocument $replaces = null): OfficialDocument
    {
        if ($replaces && $replaces->status !== 'current') {
            throw new AccountingRefusal(__('Seule la version en vigueur peut être remplacée.'));
        }
        $path = $this->storePdf($file, 'official-documents/' . now()->format('Y'));

        return DB::transaction(function () use ($d, $file, $by, $replaces, $path) {
            if ($replaces) {
                OfficialDocument::whereKey($replaces->id)->lockForUpdate()->update(['status' => 'archived', 'archived_at' => now()]);
            }

            return OfficialDocument::create([
                'category' => $replaces?->category ?? $d['category'], 'title' => $replaces?->title ?? trim($d['title']),
                'version_label' => ($d['version_label'] ?? null) ? trim($d['version_label']) : null,
                'effective_on' => $d['effective_on'] ?? null, 'file_path' => $path, 'file_size' => (int) $file->getSize(),
                'sha256' => hash_file('sha256', Storage::disk('local')->path($path)), 'status' => 'current',
                'replaces_id' => $replaces?->id, 'uploaded_by' => $by->id,
            ]);
        });
    }

    public function download(string $path, string $name)
    {
        $disk = Storage::disk('local');
        abort_unless($path !== '' && $disk->exists($path), 404);

        return response()->download($disk->path($path), Str::slug($name) . '.pdf', [
            'Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => 'sandbox',
        ])->setPrivate()->setCache(['no_store' => true]);
    }

    /** Mandats en cours dont l'échéance est passée ou arrive dans les 90 jours. */
    public static function mandateAlerts()
    {
        return BodyMandate::with('body')->whereNull('ended_on')->whereNotNull('ends_on')
            ->whereDate('ends_on', '<=', today()->addDays(90))->orderBy('ends_on')->get();
    }

    private function storePdf(UploadedFile $file, string $dir): string
    {
        $fh = fopen($file->getRealPath(), 'rb');
        $head = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($head !== '%PDF-') {
            throw new AccountingRefusal(__('Ce fichier n’est pas un PDF valide.'));
        }

        return $file->storeAs($dir, Str::uuid() . '.pdf', 'local');
    }
}
