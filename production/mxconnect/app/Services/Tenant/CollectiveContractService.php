<?php

namespace App\Services\Tenant;

use App\Models\Central\Organization;
use App\Models\Central\OrganizationMutualLink;
use App\Models\Tenant\CollectiveContract;
use App\Models\Tenant\CollectiveContractMember;
use App\Models\Tenant\Guarantee;
use App\Models\Tenant\Member;
use App\Models\Tenant\Subscription;
use App\Services\AccountingRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contrats collectifs des entreprises (écosystème, phase 4, lot E1 — 2026-12-19), dans la base de la
 * mutuelle.
 *
 * Règles :
 *  - un contrat ne se crée que pour une ENTREPRISE active dont le partenariat avec la mutuelle est EN
 *    VIGUEUR (lien central « employer_client » accepté par la mutuelle) ;
 *  - part patronale = POURCENTAGE de la cotisation (0 à 100), le reste est la part salariale ; aucun
 *    montant n'est inventé : la cotisation reste celle de la souscription de chaque salarié ;
 *  - un salarié = un adhérent EXISTANT (jamais de doublon) avec son matricule, qui a une souscription
 *    validée en vigueur sur la formule du contrat ; un adhérent n'est rattaché qu'à un seul contrat
 *    collectif en vigueur ; matricule unique parmi les salariés actifs du contrat ;
 *  - contrat suspendu ou terminé : aucun nouveau rattachement ; rien n'est supprimé (historique) ;
 *  - la plateforme ne détient aucun fonds : l'appel groupé et l'enregistrement des paiements de
 *    l'employeur viendront au lot E2, toujours enregistrés par la mutuelle.
 * Refus = AccountingRefusal (message affiché tel quel).
 */
class CollectiveContractService
{
    public const IMPORT_MAX = 500;

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('collective_contracts');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Entreprises partenaires (lien en vigueur) de la mutuelle courante. */
    public function partners()
    {
        $ids = OrganizationMutualLink::where('mutual_id', tenant('id'))->where('kind', 'employer_client')->where('status', 'active')->pluck('organization_id');

        return Organization::whereIn('id', $ids)->where('status', 'active')->orderBy('name')->get(['id', 'name', 'short_name']);
    }

    public function create(array $d, int $userId, string $by): CollectiveContract
    {
        $link = OrganizationMutualLink::where('mutual_id', tenant('id'))->where('kind', 'employer_client')->where('status', 'active')
            ->where('organization_id', (int) $d['organization_id'])->first();
        $org = $link ? Organization::where('status', 'active')->find($link->organization_id) : null;
        if (! $org || $org->type !== 'employer') {
            throw new AccountingRefusal(__('Cette entreprise n’est pas partenaire de la mutuelle (partenariat en vigueur requis : Paramètres → Affiliations).'));
        }
        $g = Guarantee::find((int) $d['guarantee_id']);
        if (! $g) {
            throw new AccountingRefusal(__('Formule introuvable.'));
        }
        $this->assertPercent($d['employer_share_percent']);

        return DB::transaction(function () use ($d, $org, $link, $g, $userId, $by) {
            $year = Carbon::parse($d['starts_on'])->year;
            $n = CollectiveContract::where('reference', 'like', "CC-$year-%")->lockForUpdate()->count() + 1;
            $c = new CollectiveContract([
                'reference' => sprintf('CC-%d-%03d', $year, $n), 'organization_id' => $org->id, 'organization_link_id' => $link->id,
                'employer_name' => $org->name, 'guarantee_id' => $g->id, 'employer_share_percent' => round((float) $d['employer_share_percent'], 2),
                'starts_on' => $d['starts_on'], 'status' => 'active', 'contact_name' => $d['contact_name'] ?? null,
                'contact_email' => $d['contact_email'] ?? null, 'contact_phone' => $d['contact_phone'] ?? null,
                'notes' => $d['notes'] ?? null, 'created_by' => $userId,
            ]);
            $c->log('created', $by, __(':p % à la charge de l’employeur', ['p' => self::pct($c->employer_share_percent)]));
            $c->save();

            return $c;
        });
    }

    /** Coordonnées, notes et part patronale (le changement de part est tracé dans l'historique). */
    public function update(CollectiveContract $c, array $d, string $by): void
    {
        if ($c->status === 'ended') {
            throw new AccountingRefusal(__('Ce contrat est terminé : il n’est plus modifiable.'));
        }
        $this->assertPercent($d['employer_share_percent']);
        $old = (string) $c->employer_share_percent;
        $c->fill(['employer_share_percent' => round((float) $d['employer_share_percent'], 2), 'contact_name' => $d['contact_name'] ?? null,
            'contact_email' => $d['contact_email'] ?? null, 'contact_phone' => $d['contact_phone'] ?? null, 'notes' => $d['notes'] ?? null]);
        if ($c->isDirty('employer_share_percent')) {
            $c->log('share_changed', $by, self::pct($old) . ' % → ' . self::pct($c->employer_share_percent) . ' %');
        } elseif ($c->isDirty()) {
            $c->log('updated', $by);
        }
        $c->save();
    }

    /** Suspendre, réactiver ou terminer (motif ≥ 5 pour suspendre et terminer). */
    public function setStatus(CollectiveContract $c, string $status, ?string $note, string $by): void
    {
        $note = trim((string) $note);
        $allowed = ['active' => ['suspended', 'ended'], 'suspended' => ['active', 'ended']][$c->status] ?? [];
        if (! in_array($status, $allowed, true)) {
            throw new AccountingRefusal(__('Changement de statut impossible.'));
        }
        if ($status !== 'active' && mb_strlen($note) < 5) {
            throw new AccountingRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }
        DB::transaction(function () use ($c, $status, $note, $by) {
            $c->status = $status;
            if ($status === 'ended') {
                $c->ends_on = today();
                CollectiveContractMember::where('collective_contract_id', $c->id)->where('status', 'active')
                    ->update(['status' => 'left', 'left_on' => today(), 'leave_note' => mb_substr(__('Fin du contrat collectif'), 0, 300)]);
            }
            $c->log($status, $by, $note ?: null);
            $c->save();
        });
    }

    /** Rattacher un adhérent existant (par son code) avec son matricule. */
    public function attach(CollectiveContract $c, string $memberCode, string $number, ?string $joinedOn, int $userId): CollectiveContractMember
    {
        if ($c->status !== 'active') {
            throw new AccountingRefusal(__('Ce contrat n’est pas en vigueur : aucun rattachement possible.'));
        }
        $number = trim($number);
        if ($number === '' || mb_strlen($number) > 40) {
            throw new AccountingRefusal(__('Indiquez le matricule du salarié (40 caractères au plus).'));
        }
        $joined = $joinedOn ? Carbon::parse($joinedOn)->startOfDay() : today();
        if ($joined->lt($c->starts_on)) {
            throw new AccountingRefusal(__('La date de rattachement ne peut pas précéder le début du contrat (:date).', ['date' => $c->starts_on->format('d/m/Y')]));
        }
        $member = Member::where('member_code', trim($memberCode))->first();
        if (! $member) {
            throw new AccountingRefusal(__('Aucun adhérent avec le code :code.', ['code' => trim($memberCode)]));
        }
        $status = $member->status instanceof \BackedEnum ? $member->status->value : (string) $member->status;
        if (in_array($status, ['left', 'revoked'], true)) {
            throw new AccountingRefusal(__('L’adhérent :code a quitté la mutuelle.', ['code' => $member->member_code]));
        }
        if (! $this->subscribed($member, $c, $joined)) {
            throw new AccountingRefusal(__('L’adhérent :code n’a pas de souscription validée à la formule « :formula » en vigueur à cette date : souscrivez-la d’abord.', ['code' => $member->member_code, 'formula' => $c->guarantee?->name]));
        }

        return DB::transaction(function () use ($c, $member, $number, $joined, $userId) {
            Member::whereKey($member->id)->lockForUpdate()->first();
            $busy = CollectiveContractMember::where('member_id', $member->id)->where('status', 'active')->first();
            if ($busy) {
                throw new AccountingRefusal($busy->collective_contract_id === $c->id
                    ? __('L’adhérent :code est déjà rattaché à ce contrat.', ['code' => $member->member_code])
                    : __('L’adhérent :code est déjà rattaché à un autre contrat collectif en vigueur.', ['code' => $member->member_code]));
            }
            if (CollectiveContractMember::where('collective_contract_id', $c->id)->where('status', 'active')->where('employee_number', $number)->exists()) {
                throw new AccountingRefusal(__('Le matricule :n est déjà utilisé dans ce contrat.', ['n' => $number]));
            }

            return CollectiveContractMember::create(['collective_contract_id' => $c->id, 'member_id' => $member->id, 'employee_number' => $number,
                'joined_on' => $joined->toDateString(), 'status' => 'active', 'added_by' => $userId]);
        });
    }

    /**
     * Import CSV « matricule;code adhérent[;date de rattachement JJ/MM/AAAA ou AAAA-MM-JJ] » (≤ 500 lignes).
     * Chaque ligne est traitée seule : le compte rendu liste les lignes rattachées et les refus.
     *
     * @return array{done:int, errors:list<array{line:int, message:string}>}
     */
    public function import(CollectiveContract $c, string $content, int $userId): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        if (count($lines) > self::IMPORT_MAX + 1) {
            throw new AccountingRefusal(__('Le fichier dépasse :n lignes.', ['n' => self::IMPORT_MAX]));
        }
        $done = 0;
        $errors = [];
        foreach ($lines as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = array_map('trim', str_getcsv($line, str_contains($line, ';') ? ';' : ','));
            if ($i === 0 && ! preg_match('/\d/', $cols[1] ?? '')) {
                continue;   // ligne d'en-tête
            }
            try {
                $date = null;
                if (! empty($cols[2])) {
                    $date = preg_match('#^\d{2}/\d{2}/\d{4}$#', $cols[2]) ? Carbon::createFromFormat('d/m/Y', $cols[2])->toDateString() : Carbon::parse($cols[2])->toDateString();
                }
                $this->attach($c, $cols[1] ?? '', $cols[0] ?? '', $date, $userId);
                $done++;
            } catch (AccountingRefusal $e) {
                $errors[] = ['line' => $i + 1, 'message' => $e->getMessage()];
            } catch (\Throwable) {
                $errors[] = ['line' => $i + 1, 'message' => __('Ligne illisible (attendu : matricule ; code adhérent ; date facultative).')];
            }
        }

        return ['done' => $done, 'errors' => $errors];
    }

    public function detach(CollectiveContractMember $w, ?string $leftOn, string $note): void
    {
        if ($w->status !== 'active') {
            throw new AccountingRefusal(__('Ce salarié n’est plus rattaché au contrat.'));
        }
        if (mb_strlen(trim($note)) < 5) {
            throw new AccountingRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }
        $left = $leftOn ? Carbon::parse($leftOn)->startOfDay() : today();
        if ($left->lt($w->joined_on)) {
            throw new AccountingRefusal(__('La date de sortie ne peut pas précéder la date de rattachement.'));
        }
        $w->fill(['status' => 'left', 'left_on' => $left->toDateString(), 'leave_note' => mb_substr(trim($note), 0, 300)])->save();
    }

    /**
     * Répartition des cotisations des salariés actifs : cotisation de la souscription en vigueur
     * (par période de la formule), part patronale et part salariale ; totaux.
     */
    public function split(CollectiveContract $c): array
    {
        $workers = $c->workers()->with('member')->where('status', 'active')->orderBy('employee_number')->get();
        $rows = [];
        $tot = ['contribution' => 0, 'employer' => 0, 'worker' => 0];
        foreach ($workers as $w) {
            $sub = $w->member ? $this->currentSubscription($w->member, $c) : null;
            $amount = (int) ($sub?->contribution_minor ?? 0);
            $emp = $c->employerShare($amount);
            $rows[$w->id] = ['contribution' => $amount, 'employer' => $emp, 'worker' => $amount - $emp, 'subscription' => $sub];
            $tot['contribution'] += $amount;
            $tot['employer'] += $emp;
            $tot['worker'] += $amount - $emp;
        }

        return ['workers' => $workers, 'rows' => $rows, 'totals' => $tot];
    }

    /** Contrat collectif en vigueur d'un adhérent (fiche adhérent), ou null. */
    public static function activeFor(Member $m): ?CollectiveContractMember
    {
        if (! self::ready()) {
            return null;
        }

        return CollectiveContractMember::with('contract')->where('member_id', $m->id)->where('status', 'active')->first();
    }

    // --- Demandes de l'entreprise (lot E2a, 2026-12-20) ---

    /** Demande d'ajout ou de retrait, écrite depuis l'espace organisation (dans la mutuelle, via run()). */
    public function request(CollectiveContract $c, string $kind, array $d, string $byName, int $accountId): \App\Models\Tenant\CollectiveRequest
    {
        if ($c->status !== 'active') {
            throw new AccountingRefusal(__('Ce contrat n’est pas en vigueur : aucune demande possible.'));
        }
        $base = ['collective_contract_id' => $c->id, 'kind' => $kind, 'status' => 'pending', 'note' => $d['note'] ?? null,
            'effective_on' => $d['effective_on'] ?? null, 'requested_by_name' => mb_substr($byName, 0, 180), 'requested_by_account' => $accountId];
        if ($kind === 'add') {
            $number = trim((string) ($d['employee_number'] ?? ''));
            if (CollectiveContractMember::where('collective_contract_id', $c->id)->where('status', 'active')->where('employee_number', $number)->exists()) {
                throw new AccountingRefusal(__('Le matricule :n est déjà utilisé dans ce contrat.', ['n' => $number]));
            }
            if (\App\Models\Tenant\CollectiveRequest::where('collective_contract_id', $c->id)->where('status', 'pending')->where('kind', 'add')
                ->get()->contains(fn ($r) => ($r->payload['employee_number'] ?? null) === $number)) {
                throw new AccountingRefusal(__('Une demande d’ajout est déjà en attente pour le matricule :n.', ['n' => $number]));
            }
            $payload = ['employee_number' => $number, 'last_name' => trim($d['last_name']), 'first_name' => trim($d['first_name']),
                'birth_date' => $d['birth_date'], 'sex' => $d['sex'], 'phone' => $d['phone'] ?? null];

            return \App\Models\Tenant\CollectiveRequest::create($base + ['payload' => $payload]);
        }
        $w = CollectiveContractMember::where('collective_contract_id', $c->id)->where('status', 'active')->find((int) ($d['worker_id'] ?? 0));
        if (! $w) {
            throw new AccountingRefusal(__('Ce salarié n’est plus rattaché au contrat.'));
        }
        if (\App\Models\Tenant\CollectiveRequest::where('collective_contract_member_id', $w->id)->where('status', 'pending')->exists()) {
            throw new AccountingRefusal(__('Une demande est déjà en attente pour ce salarié.'));
        }
        if (! empty($d['effective_on']) && Carbon::parse($d['effective_on'])->lt($w->joined_on)) {
            throw new AccountingRefusal(__('La date de sortie ne peut pas précéder la date de rattachement.'));
        }

        return \App\Models\Tenant\CollectiveRequest::create($base + ['collective_contract_member_id' => $w->id]);
    }

    /** Retrait d'une demande encore en attente, par l'entreprise. */
    public function withdrawRequest(\App\Models\Tenant\CollectiveRequest $r): void
    {
        $n = \App\Models\Tenant\CollectiveRequest::whereKey($r->id)->where('status', 'pending')->update(['status' => 'withdrawn', 'decided_at' => now()]);
        if ($n === 0) {
            throw new AccountingRefusal(__('Cette demande a déjà été traitée.'));
        }
    }

    /**
     * Décision de la mutuelle. Ajout appliqué = rattachement d'un adhérent EXISTANT (code saisi par la
     * mutuelle, après inscription et souscription au besoin) avec le matricule demandé ; retrait
     * appliqué = sortie à la date demandée. Refus motivé (≥ 5 caractères).
     */
    public function decideRequest(\App\Models\Tenant\CollectiveRequest $r, bool $apply, ?string $memberCode, ?string $note, int $userId): void
    {
        $note = trim((string) $note);
        if (! $apply && mb_strlen($note) < 5) {
            throw new AccountingRefusal(__('Indiquez un motif (5 caractères au moins).'));
        }
        DB::transaction(function () use ($r, $apply, $memberCode, $note, $userId) {
            $r = \App\Models\Tenant\CollectiveRequest::with('contract', 'worker')->whereKey($r->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') {
                throw new AccountingRefusal(__('Cette demande a déjà été traitée.'));
            }
            if ($apply && $r->kind === 'add') {
                if (trim((string) $memberCode) === '') {
                    throw new AccountingRefusal(__('Indiquez le code de l’adhérent à rattacher (inscrivez-le d’abord s’il n’existe pas).'));
                }
                $this->attach($r->contract, (string) $memberCode, (string) ($r->payload['employee_number'] ?? ''), $r->effective_on?->toDateString(), $userId);
            } elseif ($apply) {
                $this->detach($r->worker, $r->effective_on?->toDateString(), $note !== '' ? $note : __('Retrait demandé par l’entreprise'));
            }
            $r->fill(['status' => $apply ? 'applied' : 'rejected', 'decision_note' => $note !== '' ? $note : null, 'decided_by' => $userId, 'decided_at' => now()])->save();
        });
    }

    /**
     * Statut de couverture d'un salarié, SANS motif : covered | suspended | not_covered.
     * Suspendu = adhérent suspendu ou échéance impayée au-delà du délai de grâce (ArrearsPolicy).
     */
    public function coverageStatus(CollectiveContractMember $w, CollectiveContract $c): string
    {
        $m = $w->member;
        if (! $m) {
            return 'not_covered';
        }
        $status = $m->status instanceof \BackedEnum ? $m->status->value : (string) $m->status;
        if (in_array($status, ['left', 'revoked'], true)) {
            return 'not_covered';
        }
        $sub = $this->currentSubscription($m, $c);
        if (! $sub) {
            return 'not_covered';
        }
        if ($status === 'suspended' || \App\Support\ArrearsPolicy::suspending(\App\Models\Tenant\ContributionSchedule::where('subscription_id', $sub->id))->exists()) {
            return 'suspended';
        }

        return 'covered';
    }

    private function subscribed(Member $m, CollectiveContract $c, Carbon $on): bool
    {
        return Subscription::where('member_id', $m->id)->where('status', 'validated')
            ->whereIn('guarantee_version_id', \App\Models\Tenant\GuaranteeVersion::where('guarantee_id', $c->guarantee_id)->select('id'))
            ->whereDate('effective_date', '<=', $on->toDateString())
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $on->toDateString()))->exists();
    }

    private function currentSubscription(Member $m, CollectiveContract $c): ?Subscription
    {
        $today = today()->toDateString();

        return Subscription::where('member_id', $m->id)->where('status', 'validated')
            ->whereIn('guarantee_version_id', \App\Models\Tenant\GuaranteeVersion::where('guarantee_id', $c->guarantee_id)->select('id'))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today))->orderByDesc('effective_date')->first();
    }

    /** Pourcentage lisible (60.00 → 60, 12.50 → 12.5). */
    public static function pct($p): string
    {
        return rtrim(rtrim(number_format((float) $p, 2, '.', ''), '0'), '.');
    }

    private function assertPercent($p): void
    {
        if (! is_numeric($p) || (float) $p < 0 || (float) $p > 100) {
            throw new AccountingRefusal(__('La part patronale est un pourcentage entre 0 et 100.'));
        }
    }
}
