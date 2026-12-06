<?php

namespace App\Services;

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Central\SupervisionMessage;
use App\Models\Central\SupervisionMission;
use App\Models\Central\SupervisionRecommendation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Missions de supervision (écosystème, phase 4, lot F3 — 2026-12-18).
 *
 * Une FÉDÉRATION ouvre une mission auprès d'une mutuelle dont l'affiliation est EN VIGUEUR ; les deux
 * côtés échangent des messages et des PDF ; la fédération émet des recommandations numérotées ; la
 * mutuelle y répond (en cours, réalisée) depuis son back-office ; la fédération les lève ou les rouvre.
 * La mission se clôture avec un rapport, seulement quand aucune recommandation n'est en attente.
 *
 * Règles :
 *  - rien n'est lu dans la base de la mutuelle : la fédération ne voit que ce que la mutuelle écrit ;
 *  - affiliation terminée ou organisation suspendue = mission en lecture seule (sauf annulation) ;
 *  - pièces : vrais PDF (%PDF-), 10 Mo, disque central privé « org_private », téléchargement isolé ;
 *  - compteurs de non-lus par côté ; refus = OrganizationRefusal (message affiché tel quel).
 */
class SupervisionService
{
    public const MAX_KB = 10240;
    public const DISK = 'org_private';

    public static function ready(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::connection('central')->hasTable('supervision_missions');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Mutuelles où la fédération peut ouvrir une mission (affiliation en vigueur). */
    public function eligibleMutuals(Organization $org)
    {
        return OrganizationMutualLink::with('mutual:id,name')->where('organization_id', $org->id)
            ->where('kind', 'federation_member')->where('status', 'active')->get()
            ->pluck('mutual')->filter()->sortBy('name')->values();
    }

    public function open(Organization $org, string $mutualId, array $d, int $accountId, string $by): SupervisionMission
    {
        $this->assertFederationActive($org);
        if (! $this->linkActive($org->id, $mutualId)) {
            throw new OrganizationRefusal(__('Cette mutuelle n’est pas affiliée à votre fédération (affiliation en vigueur requise).'));
        }

        return DB::connection('central')->transaction(function () use ($org, $mutualId, $d, $accountId, $by) {
            $year = now()->year;
            $n = SupervisionMission::where('reference', 'like', "MIS-$year-%")->lockForUpdate()->count() + 1;
            $m = new SupervisionMission([
                'reference' => sprintf('MIS-%d-%04d', $year, $n), 'organization_id' => $org->id, 'mutual_id' => $mutualId,
                'title' => trim($d['title']), 'theme' => $d['theme'], 'objective' => trim($d['objective']),
                'planned_from' => $d['planned_from'] ?? null, 'planned_to' => $d['planned_to'] ?? null,
                'status' => 'open', 'opened_by' => $accountId, 'opened_by_name' => $by, 'mutual_unread' => 1,
            ]);
            $m->log('opened', $by);
            $m->save();
            $m->messages()->create(['side' => 'system', 'body' => 'Mission ouverte par la fédération.']);

            return $m;
        });
    }

    /** Message d'un côté (federation | mutual), avec un PDF facultatif. */
    public function message(SupervisionMission $m, string $side, string $by, string $body, ?UploadedFile $file = null): SupervisionMessage
    {
        $this->assertActive($m);
        $body = trim($body);
        if ($body === '' && ! $file) {
            throw new OrganizationRefusal(__('Écrivez un message ou joignez un document.'));
        }
        $att = $file ? $this->storePdf($file, $m->id) : [];

        return DB::connection('central')->transaction(function () use ($m, $side, $by, $body, $att) {
            $msg = $m->messages()->create(['side' => $side, 'author_name' => $by, 'body' => $body !== '' ? $body : __('Document joint.')] + $att);
            $this->bump($m, $side);

            return $msg;
        });
    }

    public function recommend(SupervisionMission $m, array $d, string $by): SupervisionRecommendation
    {
        $this->assertActive($m);

        return DB::connection('central')->transaction(function () use ($m, $d, $by) {
            SupervisionMission::whereKey($m->id)->lockForUpdate()->first();
            $r = new SupervisionRecommendation([
                'supervision_mission_id' => $m->id, 'number' => (int) $m->recommendations()->max('number') + 1,
                'body' => trim($d['body']), 'priority' => $d['priority'] ?? 'normal', 'due_on' => $d['due_on'] ?? null, 'status' => 'open',
            ]);
            $r->log('issued', $by);
            $r->save();
            $this->bump($m, 'federation');

            return $r;
        });
    }

    /** Réponse de la mutuelle : en cours de mise en œuvre, ou déclarée réalisée. */
    public function respond(SupervisionRecommendation $r, string $status, string $response, string $by): void
    {
        $m = $r->mission;
        $this->assertActive($m);
        if (! in_array($status, ['in_progress', 'done_declared'], true)) {
            throw new OrganizationRefusal(__('Réponse inconnue.'));
        }
        if (mb_strlen(trim($response)) < 5) {
            throw new OrganizationRefusal(__('Décrivez ce qui a été fait ou prévu (5 caractères au moins).'));
        }
        DB::connection('central')->transaction(function () use ($r, $m, $status, $response, $by) {
            $r = SupervisionRecommendation::whereKey($r->id)->lockForUpdate()->firstOrFail();
            if (! $r->isPending()) {
                throw new OrganizationRefusal(__('Cette recommandation est déjà levée ou retirée.'));
            }
            $r->fill(['status' => $status, 'mutual_response' => trim($response), 'responded_at' => now(), 'responded_by_name' => $by]);
            $r->log($status, $by);
            $r->save();
            $this->bump($m, 'mutual');
        });
    }

    /** Décision de la fédération : lever (close), rouvrir (reopen, motif) ou retirer (cancel, motif). */
    public function review(SupervisionRecommendation $r, string $decision, ?string $note, string $by): void
    {
        $m = $r->mission;
        $note = trim((string) $note);
        DB::connection('central')->transaction(function () use ($r, $m, $decision, $note, $by) {
            $r = SupervisionRecommendation::whereKey($r->id)->lockForUpdate()->firstOrFail();
            if ($decision === 'cancel') {
                if (! $m->isOpen() || ! $r->isPending()) {
                    throw new OrganizationRefusal(__('Cette recommandation est déjà levée ou retirée.'));
                }
                $this->requireNote($note);
                $r->fill(['status' => 'cancelled', 'review_note' => $note, 'closed_at' => now()]);
            } else {
                $this->assertActive($m);
                if ($r->status !== 'done_declared') {
                    throw new OrganizationRefusal(__('La mutuelle n’a pas encore déclaré cette recommandation réalisée.'));
                }
                if ($decision === 'close') {
                    $r->fill(['status' => 'closed', 'review_note' => $note !== '' ? $note : null, 'closed_at' => now()]);
                } elseif ($decision === 'reopen') {
                    $this->requireNote($note);
                    $r->fill(['status' => 'open', 'review_note' => $note]);
                } else {
                    throw new OrganizationRefusal(__('Décision inconnue.'));
                }
            }
            $r->log($decision, $by, $note ?: null);
            $r->save();
            $this->bump($m, 'federation');
        });
    }

    public function close(SupervisionMission $m, string $report, string $by): void
    {
        $this->assertActive($m);
        if (mb_strlen(trim($report)) < 20) {
            throw new OrganizationRefusal(__('Rédigez les conclusions de la mission (20 caractères au moins).'));
        }
        DB::connection('central')->transaction(function () use ($m, $report, $by) {
            $m = SupervisionMission::whereKey($m->id)->lockForUpdate()->firstOrFail();
            $pending = $m->recommendations()->whereIn('status', SupervisionRecommendation::PENDING)->count();
            if ($pending > 0) {
                throw new OrganizationRefusal(trans_choice('Impossible de clôturer : :count recommandation est encore en attente (à lever ou à retirer).|Impossible de clôturer : :count recommandations sont encore en attente (à lever ou à retirer).', $pending, ['count' => $pending]));
            }
            $m->fill(['status' => 'closed', 'report' => trim($report), 'closed_at' => now(), 'closed_by_name' => $by]);
            $m->log('closed', $by);
            $m->save();
            $m->messages()->create(['side' => 'system', 'body' => 'Mission clôturée par la fédération.']);
            $this->bump($m, 'federation');
        });
    }

    public function cancel(SupervisionMission $m, string $note, string $by): void
    {
        if (! $m->isOpen()) {
            throw new OrganizationRefusal(__('Cette mission n’est plus en cours.'));
        }
        $note = trim($note);
        $this->requireNote($note);
        DB::connection('central')->transaction(function () use ($m, $note, $by) {
            $m = SupervisionMission::whereKey($m->id)->lockForUpdate()->firstOrFail();
            $m->fill(['status' => 'cancelled', 'cancel_note' => $note, 'closed_at' => now(), 'closed_by_name' => $by]);
            $m->log('cancelled', $by, $note);
            $m->save();
            $m->messages()->create(['side' => 'system', 'body' => 'Mission annulée par la fédération.']);
            $this->bump($m, 'federation');
        });
    }

    /** Remise à zéro des non-lus du côté qui consulte (jamais pour un rôle en lecture d'audit). */
    public function markRead(SupervisionMission $m, string $side): void
    {
        $col = $side === 'federation' ? 'federation_unread' : 'mutual_unread';
        if ((int) $m->{$col} > 0) {
            SupervisionMission::whereKey($m->id)->update([$col => 0]);
        }
    }

    /** Raison pour laquelle la mission est en lecture seule, ou null. */
    public function blocker(SupervisionMission $m): ?string
    {
        if (! $m->isOpen()) {
            return __('Cette mission n’est plus en cours : elle reste consultable.');
        }
        if ($m->organization?->status !== 'active') {
            return __('La fédération est suspendue : la mission est en lecture seule.');
        }
        if (! $this->linkActive($m->organization_id, $m->mutual_id)) {
            return __('L’affiliation n’est plus en vigueur : la mission est en lecture seule.');
        }

        return null;
    }

    public function download(SupervisionMessage $msg)
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($msg->attachment_path && $disk->exists($msg->attachment_path), 404);

        return response()->download($disk->path($msg->attachment_path), Str::slug(pathinfo((string) $msg->attachment_name, PATHINFO_FILENAME) ?: 'document') . '.pdf', [
            'Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => 'sandbox',
        ])->setPrivate()->setCache(['no_store' => true]);
    }

    private function assertActive(SupervisionMission $m): void
    {
        if ($why = $this->blocker($m)) {
            throw new OrganizationRefusal($why);
        }
    }

    private function assertFederationActive(Organization $org): void
    {
        if ($org->type !== 'federation' || $org->status !== 'active') {
            throw new OrganizationRefusal(__('Seule une fédération active peut ouvrir une mission.'));
        }
    }

    private function linkActive(int $orgId, string $mutualId): bool
    {
        return OrganizationMutualLink::where('organization_id', $orgId)->where('mutual_id', $mutualId)
            ->where('kind', 'federation_member')->where('status', 'active')->exists();
    }

    private function requireNote(string $note): void
    {
        if (mb_strlen($note) < 5) {
            throw new OrganizationRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }
    }

    /** Un côté agit : l'autre côté a un élément non lu de plus. */
    private function bump(SupervisionMission $m, string $side): void
    {
        SupervisionMission::whereKey($m->id)->increment($side === 'federation' ? 'mutual_unread' : 'federation_unread');
    }

    private function storePdf(UploadedFile $file, int $missionId): array
    {
        $fh = fopen($file->getRealPath(), 'rb');
        $head = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($head !== '%PDF-') {
            throw new OrganizationRefusal(__('Ce fichier n’est pas un PDF valide.'));
        }
        $path = $file->storeAs('supervision/' . $missionId, Str::uuid() . '.pdf', self::DISK);

        return ['attachment_path' => $path, 'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 180),
            'attachment_size' => (int) $file->getSize(), 'attachment_sha256' => hash_file('sha256', $file->getRealPath())];
    }
}
