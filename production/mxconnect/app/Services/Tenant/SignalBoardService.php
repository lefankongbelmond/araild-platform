<?php

namespace App\Services\Tenant;

use App\Models\Central\CareProvider;
use App\Models\Tenant\Alert;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tableau des signaux anti-fraude (portail prestataire V2, fin de la phase 6 — VERSION 2027.01.11).
 *
 * Lit les signaux posés par FraudDetectionService (montant > tarif, doublons, fréquence, pharmacie, urgence…)
 * dans la base de la mutuelle : comptes par type et par établissement, part des prestations signalées,
 * délai de traitement, liste filtrée, traitement motivé (fondé / non fondé).
 *
 * Règles : un signal n'est JAMAIS un refus ni une sanction, il n'est jamais montré à l'établissement ;
 * la personne qui a saisi la prestation ne traite pas son signal ; tous les chiffres sont calculés
 * sur les données réelles de la période (aucun seuil ni taux inventé).
 */
class SignalBoardService
{
    public const STATUSES = ['open' => 'À traiter', 'founded' => 'Fondés', 'unfounded' => 'Non fondés', 'cleared' => 'Tous les traités', 'all' => 'Tous'];
    public const LEVELS = ['critical', 'watch', 'normal'];
    public const MAX_DAYS = 366;
    public const DEFAULT_DAYS = 90;
    public const MAX_BULK = 100;
    public const TOP_PROVIDERS = 15;

    public static function ready(): bool
    {
        return Alert::hasBoardColumns();
    }

    /** Filtres normalisés (liste blanche). */
    public function filters(array $in): array
    {
        $to = $this->date($in['au'] ?? null) ?? Carbon::today();
        $from = $this->date($in['du'] ?? null) ?? $to->copy()->subDays(self::DEFAULT_DAYS - 1);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > self::MAX_DAYS - 1) {
            $from = $to->copy()->subDays(self::MAX_DAYS - 1);
        }
        $status = (string) ($in['statut'] ?? 'open');

        return [
            'status'   => array_key_exists($status, self::STATUSES) ? $status : 'open',
            'level'    => in_array($in['niveau'] ?? null, self::LEVELS, true) ? $in['niveau'] : null,
            'category' => in_array($in['categorie'] ?? null, Alert::CATEGORIES, true) ? $in['categorie'] : null,
            'code'     => in_array($in['signal'] ?? null, Alert::CODES, true) ? $in['signal'] : null,
            'provider' => ctype_digit((string) ($in['etablissement'] ?? '')) ? (int) $in['etablissement'] : null,
            'from'     => $from->startOfDay(),
            'to'       => $to->endOfDay(),
        ];
    }

    /** Paramètres d'URL correspondant aux filtres (liens, export). */
    public function params(array $f, array $extra = []): array
    {
        return array_filter([
            'statut' => $f['status'] === 'open' ? null : $f['status'], 'niveau' => $f['level'], 'categorie' => $f['category'],
            'signal' => $f['code'], 'etablissement' => $f['provider'], 'du' => $f['from']->toDateString(), 'au' => $f['to']->toDateString(),
        ] + $extra, fn ($v) => $v !== null && $v !== '');
    }

    /** Signaux de la période, avec tous les filtres sauf (au choix) le statut. */
    public function scoped(array $f, bool $withStatus = true)
    {
        $q = Alert::query()->where('alerts.object_type', Prestation::class)
            ->whereBetween('alerts.created_at', [$f['from'], $f['to']])
            ->when($f['level'], fn ($q, $v) => $q->where('alerts.level', $v))
            ->when($f['category'], fn ($q, $v) => $q->where('alerts.category', $v))
            ->when($f['code'], fn ($q, $v) => $q->where('alerts.code', $v))
            ->when($f['provider'], fn ($q, $v) => $q->whereIn('alerts.object_id', Prestation::withTrashed()->select('id')->where('provider_id', $v)));

        if ($withStatus) {
            match ($f['status']) {
                'open'      => $q->where('alerts.status', 'open'),
                'founded'   => $q->where('alerts.status', 'cleared')->where('alerts.decision', 'founded'),
                'unfounded' => $q->where('alerts.status', 'cleared')->where('alerts.decision', 'unfounded'),
                'cleared'   => $q->where('alerts.status', 'cleared'),
                default     => null,
            };
        }

        return $q;
    }

    /** Liste paginée (les signaux à traiter : critiques d'abord). */
    public function list(array $f, int $perPage = 30)
    {
        $q = $this->scoped($f)->with(['prestation.actType']);
        if ($f['status'] === 'open') {
            $q->orderByRaw("FIELD(level, 'critical', 'watch', 'normal')")->orderByDesc('alerts.created_at');
        } else {
            $q->orderByDesc('alerts.created_at');
        }

        return $q->orderByDesc('alerts.id')->paginate($perPage)->withQueryString();
    }

    /** Chiffres de la période (tous statuts confondus, filtres appliqués). */
    public function board(array $f): array
    {
        $g = (new Alert)->getConnection()->getQueryGrammar();
        $w = fn (string $c) => $g->wrap($c);

        $totals = ['total' => 0, 'open' => 0, 'founded' => 0, 'unfounded' => 0, 'cleared_plain' => 0, 'critical_open' => 0];
        $rows = $this->scoped($f, false)->toBase()
            ->selectRaw("{$w('alerts.status')} as st, {$w('alerts.decision')} as de, {$w('alerts.level')} as lv, count(*) as n")
            ->groupBy('alerts.status', 'alerts.decision', 'alerts.level')->get();
        foreach ($rows as $r) {
            $n = (int) $r->n;
            $totals['total'] += $n;
            if ($r->st === 'open') {
                $totals['open'] += $n;
                $totals['critical_open'] += $r->lv === 'critical' ? $n : 0;
            } elseif ($r->de === 'founded') {
                $totals['founded'] += $n;
            } elseif ($r->de === 'unfounded') {
                $totals['unfounded'] += $n;
            } else {
                $totals['cleared_plain'] += $n;
            }
        }

        // Par type de signal.
        $byCode = [];
        $rows = $this->scoped($f, false)->toBase()
            ->selectRaw("{$w('alerts.code')} as code, {$w('alerts.status')} as st, {$w('alerts.decision')} as de, count(*) as n")
            ->groupBy('alerts.code', 'alerts.status', 'alerts.decision')->get();
        foreach ($rows as $r) {
            $k = $r->code ?: 'unknown';
            $byCode[$k] ??= ['code' => $k, 'total' => 0, 'open' => 0, 'founded' => 0, 'unfounded' => 0];
            $byCode[$k]['total'] += (int) $r->n;
            $key = $r->st === 'open' ? 'open' : ($r->de === 'founded' ? 'founded' : ($r->de === 'unfounded' ? 'unfounded' : null));
            if ($key) {
                $byCode[$k][$key] += (int) $r->n;
            }
        }
        usort($byCode, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Par établissement : signaux, prestations signalées / prestations enregistrées dans la période.
        $rows = $this->scoped($f, false)->toBase()
            ->join('prestations', 'prestations.id', '=', 'alerts.object_id')
            ->selectRaw("{$w('prestations.provider_id')} as pid, count(*) as n, count(distinct {$w('alerts.object_id')}) as flagged, "
                . "sum(case when {$w('alerts.status')} = 'open' then 1 else 0 end) as open_n, "
                . "sum(case when {$w('alerts.decision')} = 'founded' then 1 else 0 end) as founded_n")
            ->groupBy('prestations.provider_id')->orderByDesc('flagged')->limit(self::TOP_PROVIDERS)->get();
        $ids = $rows->pluck('pid')->map(fn ($v) => (int) $v)->all();
        $volumes = $ids === [] ? collect() : Prestation::query()->whereIn('provider_id', $ids)
            ->whereBetween('created_at', [$f['from'], $f['to']])
            ->groupBy('provider_id')->selectRaw("{$w('provider_id')} as pid, count(*) as n")->toBase()->get()->pluck('n', 'pid');
        $names = $this->providerNames($ids);
        $byProvider = $rows->map(fn ($r) => [
            'id' => (int) $r->pid, 'name' => $names[(int) $r->pid] ?? '#' . $r->pid, 'signals' => (int) $r->n, 'flagged' => (int) $r->flagged,
            'open' => (int) $r->open_n, 'founded' => (int) $r->founded_n, 'volume' => (int) ($volumes[$r->pid] ?? 0),
        ])->all();

        // Délai moyen de traitement (signaux décidés de la période).
        $avg = $this->scoped($f, false)->toBase()->where('alerts.status', 'cleared')->whereNotNull('alerts.cleared_at')
            ->selectRaw("avg(timestampdiff(hour, {$w('alerts.created_at')}, {$w('alerts.cleared_at')})) as h")->value('h');

        return ['totals' => $totals, 'by_code' => $byCode, 'by_provider' => $byProvider,
            'avg_hours' => $avg === null ? null : round((float) $avg, 1)];
    }

    /** Établissements qui ont au moins un signal (pour le filtre). */
    public function providerOptions(): array
    {
        $ids = Alert::query()->where('alerts.object_type', Prestation::class)->toBase()
            ->join('prestations', 'prestations.id', '=', 'alerts.object_id')
            ->distinct()->pluck('prestations.provider_id')->map(fn ($v) => (int) $v)->all();
        $names = $this->providerNames($ids);
        asort($names);

        return $names;
    }

    public function providerNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return CareProvider::on('central')->whereIn('id', array_unique($ids))->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    }

    /** Traite un signal : décision motivée, jamais par la personne qui a saisi la prestation. */
    public function treat(int $alertId, string $decision, string $note, User $user): Alert
    {
        if (! array_key_exists($decision, Alert::DECISIONS)) {
            throw new AccountingRefusal(__('Choisissez « fondé » ou « non fondé ».'));
        }
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw new AccountingRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }

        return DB::connection((new Alert)->getConnectionName())->transaction(function () use ($alertId, $decision, $note, $user) {
            $alert = Alert::whereKey($alertId)->lockForUpdate()->first();
            if (! $alert || $alert->object_type !== Prestation::class) {
                throw new AccountingRefusal(__('Signal introuvable.'));
            }
            if ($alert->status !== 'open') {
                throw new AccountingRefusal(__('Ce signal a déjà été traité.'));
            }
            $p = Prestation::withTrashed()->find($alert->object_id);
            if ($p && $p->isCapturedBy($user)) {
                throw new AccountingRefusal(__('Vous avez saisi cette prestation : une autre personne de l’équipe doit traiter ce signal.'));
            }
            $alert->update(['status' => 'cleared', 'decision' => $decision, 'decision_note' => mb_substr($note, 0, 1000),
                'cleared_by' => $user->id, 'cleared_at' => now()]);

            return $alert;
        });
    }

    /** Traitement groupé : même décision et même motif ; renvoie [traités, écartés]. */
    public function treatMany(array $ids, string $decision, string $note, User $user): array
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::MAX_BULK);
        if ($ids === []) {
            throw new AccountingRefusal(__('Choisissez au moins un signal.'));
        }
        if (! array_key_exists($decision, Alert::DECISIONS)) {
            throw new AccountingRefusal(__('Choisissez « fondé » ou « non fondé ».'));
        }
        if (mb_strlen(trim($note)) < 5) {
            throw new AccountingRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }
        $done = 0;
        $skipped = 0;
        foreach ($ids as $id) {
            try {
                $this->treat($id, $decision, $note, $user);
                $done++;
            } catch (AccountingRefusal) {
                $skipped++;   // déjà traité ou saisi par cette personne : laissé tel quel
            }
        }

        return [$done, $skipped];
    }

    private function date(?string $v): ?Carbon
    {
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $v);
        } catch (\Throwable) {
            return null;
        }
    }
}
