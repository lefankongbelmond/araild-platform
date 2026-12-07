<?php

namespace App\Services\Partner;

use App\Models\Central\DemoRequest;
use App\Models\Central\Organization;
use App\Models\Partner\PartnerApplication;
use App\Models\Partner\PartnerProfile;
use App\Services\Organization\OrganizationAccountService;
use App\Services\OrganizationRefusal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Programme partenaire (écosystème, phase 6, lot PA1 — 2026-12-30).
 *
 * Candidature publique → décision de l'équipe MX-CONNECT (acceptation = organisation « partner » + premier
 * accès + code ; refus motivé). Code de parrainage → lien /?ref=CODE et QR. Une visite venue du lien pose un
 * cookie (premier lien gardé 90 jours) et incrémente un compteur journalier SANS adresse IP ; une demande de
 * démonstration envoyée ensuite est rattachée au partenaire. Le partenaire ne voit jamais l'identité ni les
 * coordonnées du demandeur (PA2 : consentement du prospect). Aucune rémunération n'est calculée ici (PA3).
 */
class PartnerProgramService
{
    public const COOKIE = 'mx_ref';
    public const COOKIE_DAY = 'mx_ref_day';
    public const COOKIE_DAYS = 90;
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sans O, I, 0, 1 (lisibles à l'oral)

    public function __construct(private OrganizationAccountService $accounts) {}

    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('partner_profiles');
        } catch (\Throwable) {
            return false;
        }
    }

    public function apply(array $d): PartnerApplication
    {
        return PartnerApplication::create([
            'contact_name' => trim($d['contact_name']), 'organisation' => trim($d['organisation']), 'kind' => $d['kind'],
            'email' => Str::lower(trim($d['email'])), 'phone' => $d['phone'] ?? null, 'country' => $d['country'] ?? null,
            'city' => $d['city'] ?? null, 'message' => $d['message'] ?? null, 'status' => 'new',
        ]);
    }

    /**
     * Accepte une candidature : organisation partenaire active, premier accès « responsable » (mot de passe
     * provisoire renvoyé une fois), code de parrainage. Une seule décision par candidature.
     *
     * @return array{0: Organization, 1: ?string, 2: PartnerProfile}
     */
    public function approve(PartnerApplication $app, array $person, ?string $by): array
    {
        return DB::connection('central')->transaction(function () use ($app, $person, $by) {
            $app = PartnerApplication::whereKey($app->id)->lockForUpdate()->firstOrFail();
            if ($app->status !== 'new') {
                throw new OrganizationRefusal(__('Cette candidature a déjà été traitée.'));
            }
            $org = Organization::create(['type' => 'partner', 'name' => $app->organisation, 'city' => $app->city,
                'contact_name' => $app->contact_name, 'contact_email' => $app->email, 'contact_phone' => $app->phone, 'status' => 'active']);
            $org->log('created', $by, __('Candidature au programme partenaire n° :n', ['n' => $app->id]));
            $org->save();
            [, $temp] = $this->accounts->add($org, $person + ['role' => 'admin'], $by);
            $profile = $this->enable($org, $by);
            $app->forceFill(['status' => 'approved', 'decided_by_name' => $by, 'decided_at' => now(), 'organization_id' => $org->id])->save();

            return [$org, $temp, $profile];
        });
    }

    public function reject(PartnerApplication $app, string $note, ?string $by): void
    {
        DB::connection('central')->transaction(function () use ($app, $note, $by) {
            $app = PartnerApplication::whereKey($app->id)->lockForUpdate()->firstOrFail();
            if ($app->status !== 'new') {
                throw new OrganizationRefusal(__('Cette candidature a déjà été traitée.'));
            }
            $app->forceFill(['status' => 'rejected', 'decision_note' => trim($note), 'decided_by_name' => $by, 'decided_at' => now()])->save();
        });
    }

    /** Active le programme pour une organisation de type partenaire (crée son code s'il n'existe pas). */
    public function enable(Organization $org, ?string $by): PartnerProfile
    {
        if ($org->type !== 'partner') {
            throw new OrganizationRefusal(__('Seule une organisation de type partenaire peut avoir un code de parrainage.'));
        }
        $p = PartnerProfile::firstOrNew(['organization_id' => $org->id]);
        if (! $p->exists) {
            $p->code = self::newCode();
            $p->status = 'active';
            $p->log('enabled', $by);
            $p->save();
        }

        return $p;
    }

    public function setStatus(PartnerProfile $p, string $status, ?string $by): void
    {
        $p->status = $status === 'paused' ? 'paused' : 'active';
        $p->log('status:' . $p->status, $by);
        $p->save();
    }

    public static function newCode(): string
    {
        do {
            $code = 'MX';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (PartnerProfile::where('code', $code)->exists());

        return $code;
    }

    /** Profil d'un code UTILISABLE (programme actif, organisation active). */
    public static function profileForCode(?string $code): ?PartnerProfile
    {
        $code = strtoupper(trim((string) $code));
        if (! self::ready() || ! preg_match('/^MX[A-Z0-9]{6}$/', $code)) {
            return null;
        }
        $p = PartnerProfile::with('organization')->where('code', $code)->first();

        return $p && $p->status === 'active' && $p->organization?->status === 'active' && $p->organization->type === 'partner' ? $p : null;
    }

    /** Visite avec ?ref= : cookie (premier lien valide gardé) + compteur une fois par jour et par navigateur. */
    public function capture(Request $request): array
    {
        $p = self::profileForCode($request->query('ref'));
        if (! $p) {
            return [];
        }
        $cookies = [];
        if (! self::profileForCode($request->cookie(self::COOKIE))) {
            $cookies[] = cookie(self::COOKIE, $p->code, self::COOKIE_DAYS * 24 * 60, '/', null, null, true, false, 'Lax');
        }
        $dayKey = $p->code . '|' . now()->toDateString();
        if ($request->cookie(self::COOKIE_DAY) !== $dayKey) {
            DB::connection('central')->table('partner_visits')->upsert(
                [['organization_id' => $p->organization_id, 'day' => now()->toDateString(), 'visits' => 1]],
                ['organization_id', 'day'], ['visits' => DB::raw(DB::connection('central')->getQueryGrammar()->wrap('visits') . ' + 1')]
            );
            $cookies[] = cookie(self::COOKIE_DAY, $dayKey, 24 * 60, '/', null, null, true, false, 'Lax');
        }

        return $cookies;
    }

    /** Rattache une demande de démonstration au partenaire du cookie (une seule fois). */
    public function attachDemo(DemoRequest $demo, ?string $code): void
    {
        $p = self::profileForCode($code);
        if ($p) {
            DB::connection('central')->table('partner_leads')->insertOrIgnore(['organization_id' => $p->organization_id, 'demo_request_id' => $demo->id, 'created_at' => now()]);
        }
    }

    /** Chiffres du partenaire : visites (30 jours, total) et demandes de démonstration rattachées. */
    public function stats(int $orgId): array
    {
        $v = DB::connection('central')->table('partner_visits')->where('organization_id', $orgId);
        $leads = DB::connection('central')->table('partner_leads')->where('organization_id', $orgId);

        return [
            'visits_30' => (int) (clone $v)->where('day', '>=', now()->subDays(29)->toDateString())->sum('visits'),
            'visits_all' => (int) (clone $v)->sum('visits'),
            'leads' => (int) (clone $leads)->count(),
            'leads_30' => (int) (clone $leads)->where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }

    /** Demandes rattachées, SANS identité ni coordonnées : date et état de traitement seulement. */
    public function leads(int $orgId, int $limit = 50)
    {
        return DB::connection('central')->table('partner_leads')
            ->join('demo_requests', 'demo_requests.id', '=', 'partner_leads.demo_request_id')
            ->where('partner_leads.organization_id', $orgId)->orderByDesc('partner_leads.id')->limit($limit)
            ->get(['partner_leads.created_at', 'demo_requests.status', 'demo_requests.members_range']);
    }
}
