<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\MutualContext;
use App\Models\Central\CareProvider;
use App\Models\Tenant\ActType;
use App\Models\Tenant\CareClaim;
use App\Models\Tenant\Dependent;
use App\Models\Tenant\Member;
use App\Models\Tenant\Prestation;
use App\Models\Tenant\ProviderConvention;
use App\Models\Tenant\ProviderInvoice;
use App\Models\Tenant\RightsCheck;
use App\Services\ClaimCaptureService;
use App\Services\RightsVerificationService;
use App\Services\Tenant\BeneficiaryLookupService;
use App\Services\Tenant\CoverageService;
use App\Services\Tenant\InvoiceDocumentService;
use App\Services\Tenant\ProviderBillingService;
use App\Services\AccountingRefusal;
use App\Support\RightsStatus;
use App\Models\Tenant\HospitalStay;
use App\Services\Tenant\HospitalStayService;
use App\Models\Tenant\StockOutage;
use App\Services\Tenant\StockOutageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Portail des prestataires de soins conventionnés (rôle « provider », matrice des droits).
 *
 *  - Vérifier les droits d'un adhérent (code adhérent ou lien de la carte) : VERDICT seulement,
 *    jamais de donnée médicale ; chaque vérification est journalisée (rights_checks).
 *  - Déclarer une prise en charge, uniquement à partir d'une vérification positive récente
 *    (pas d'accès libre au fichier des adhérents). La mutuelle valide ensuite (« 4 yeux »).
 *  - Suivre SES prises en charge et SES factures : tout est filtré sur son provider_id.
 *  - Demander le paiement (tiers payant) des prestations validées : la mutuelle paie hors
 *    plateforme ; MX-CONNECT ne détient ni ne simule aucun fonds.
 */
class ProviderPortalController extends Controller
{
    use MutualContext;

    /** Une vérification positive permet de déclarer pendant 12 heures. */
    private const CHECK_HOURS = 12;

    public function __construct(private RightsVerificationService $rights, private ClaimCaptureService $capture) {}

    public function index(Request $request)
    {
        [$provider, $convention] = $this->context($request);

        return view('tenant.portal.index', $this->baseData($request, $provider, $convention) + ['result' => null, 'search' => null]);
    }

    public function verify(Request $request, BeneficiaryLookupService $lookup)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $data = $request->validate(['code' => ['required', 'string', 'max:500']], ['code.required' => __('Saisissez le code adhérent ou collez le lien de la carte.')]);

        // Lien ou jeton de la carte (QR) : signature vérifiée ; sinon code adhérent imprimé sur la carte.
        $id = $lookup->identify($data['code']);

        return $this->runCheck($request, $provider, $convention, $id['member'], null, $id['method'], $id['invalid_card']);
    }

    /**
     * Recherche encadrée d'un bénéficiaire sans sa carte (2026-11-17) : nom + date de naissance,
     * ou téléphone + année de naissance. Journalisée, 5 résultats au plus, code masqué.
     */
    public function search(Request $request, BeneficiaryLookupService $lookup)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $mode = $request->input('mode') === 'phone' ? 'phone' : 'name';
        $data = $mode === 'name'
            ? $request->validate([
                'last_name' => ['required', 'string', 'min:2', 'max:120'], 'first_name' => ['nullable', 'string', 'max:120'],
                'birth_date' => ['required', 'date', 'before_or_equal:today'],
            ], ['last_name.required' => __('Indiquez le nom de famille.'), 'birth_date.required' => __('La date de naissance complète est obligatoire pour une recherche par nom.')])
            : $request->validate([
                'phone' => ['required', 'string', 'max:30', 'regex:/(\D*\d){8,}/'], 'birth_year' => ['required', 'integer', 'min:1900', 'max:' . now()->year],
            ], ['phone.regex' => __('Saisissez le numéro complet (8 chiffres au moins).'), 'birth_year.required' => __('L’année de naissance est obligatoire pour une recherche par téléphone.')]);
        abort_unless(BeneficiaryLookupService::hasSearchTable(), 503, __('Mise à jour de la mutuelle en cours : réessayez dans un instant.'));

        $results = $lookup->search($mode, $data, $request->user(), $provider->id);

        return view('tenant.portal.index', $this->baseData($request, $provider, $convention) + [
            'result' => null, 'search' => ['mode' => $mode, 'results' => isset($results['too_many']) ? [] : $results, 'too_many' => isset($results['too_many'])],
        ]);
    }

    /** Vérifier les droits d'un résultat de recherche (jeton chiffré, propre à la personne connectée). */
    public function pick(Request $request, BeneficiaryLookupService $lookup)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $request->validate(['pick' => ['required', 'string', 'max:2000']]);
        $found = $lookup->pick((string) $request->input('pick'), $request->user(), $provider->id);
        abort_unless($found, 410, __('Ce résultat de recherche a expiré : relancez la recherche.'));

        return $this->runCheck($request, $provider, $convention, $found['member'], $found['dependent'], 'search');
    }

    /**
     * Estimation de la prise en charge AVANT les soins (rien n'est enregistré), à partir d'une
     * vérification positive récente : part mutuelle, part patient, part non couverte, plafond.
     */
    public function estimate(Request $request, int $check, CoverageService $coverage)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);
        $data = $request->validate(['act_type_id' => ['required', 'integer'], 'total' => ['required', 'string', 'max:20']],
            ['act_type_id.required' => __('Choisissez l’acte.'), 'total.required' => __('Indiquez le montant prévu.')]);
        abort_unless(ActType::whereKey($data['act_type_id'])->exists(), 422, __('Acte inconnu.'));
        $total = $this->currency()->toMinor($this->amount($data['total']));
        if ($total <= 0) {
            return back()->withErrors(['total' => __('Indiquez le montant prévu des soins.')]);
        }
        $version = $this->capture->versionFor($c->member, now()->toDateString());
        abort_unless($version, 422, __('Aucune garantie en cours pour cet adhérent.'));
        $dependent = RightsCheck::hasIdentificationColumns() && $c->dependent_id ? Dependent::find($c->dependent_id) : null;
        $estimate = $coverage->estimate($version, $c->member, (int) $data['act_type_id'], $total, now()->toDateString(), $dependent, $provider->id,
            ['emergency' => $request->boolean('emergency'), 'accident' => $request->boolean('accident')]);

        return $this->resultView($request, $provider, $convention, $this->verdictFor($c), $estimate);
    }

    public function declare(Request $request, int $check)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);

        return view('tenant.portal.declare', [
            'provider' => $provider, 'check' => $c, 'member' => $c->member,
            'dependents' => $c->member->dependents()->where('status', 'active')->orderBy('first_name')->get(),
            'acts' => ActType::orderBy('label')->get(),
            'currency' => $this->currency(),
            'checkedDependent' => RightsCheck::hasIdentificationColumns() ? $c->dependent_id : null,
        ]);
    }

    public function storeDeclaration(Request $request, int $check)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);
        $member = $c->member;
        $data = $request->validate([
            'beneficiary' => ['required', 'string'],
            'act_type_id' => ['required', 'integer'],
            'care_date'   => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . now()->subDays(30)->toDateString()],
            'total'       => ['required', 'string', 'max:20'],
        ], [
            'care_date.before_or_equal' => __('La date des soins ne peut pas être dans le futur.'),
            'care_date.after_or_equal'  => __('Les soins de plus de 30 jours se déclarent auprès de la mutuelle.'),
        ]);
        abort_unless(ActType::whereKey($data['act_type_id'])->exists(), 422, __('Acte inconnu.'));
        $dependentId = null;
        if ($data['beneficiary'] !== 'member') {
            $dependentId = $member->dependents()->where('status', 'active')->whereKey((int) $data['beneficiary'])->value('id');
            abort_unless($dependentId, 422, __('Bénéficiaire inconnu.'));
        }
        return $this->declareCare($request, $provider, $member, $dependentId, $data, null);
    }

    /**
     * Enregistre une déclaration de soins (commun à la déclaration simple et aux soins d'un séjour,
     * lot P4) : double saisie probable → confirmation ; droits refusés → rien n'est enregistré.
     */
    private function declareCare(Request $request, CareProvider $provider, Member $member, ?int $dependentId, array $data, ?\App\Models\Tenant\HospitalStay $stay)
    {
        $total = $this->amount($data['total']);
        if ($total <= 0) {
            return back()->withInput()->withErrors(['total' => __('Indiquez le montant total des soins.')]);
        }

        // Double saisie probable (2026-11-15) : même établissement, même personne, même acte, même
        // date, déjà déclarée et non rejetée => confirmation explicite exigée. Ce n'est PAS un refus :
        // deux actes identiques le même jour peuvent être réels ; le contrôle anti-fraude de la
        // mutuelle reçoit de toute façon un signal à examiner. Une prise en charge faite par un AUTRE
        // établissement n'est jamais révélée ici (confidentialité du parcours de soins).
        $twin = Prestation::where('provider_id', $provider->id)->where('act_type_id', (int) $data['act_type_id'])
            ->whereDate('care_date', $data['care_date'])->where('status', '!=', 'rejected')
            ->whereHas('careClaim', fn ($q) => $q->where('member_id', $member->id)
                ->when($dependentId, fn ($w) => $w->where('dependent_id', $dependentId), fn ($w) => $w->whereNull('dependent_id')))
            ->latest('id')->first();
        if ($twin && ! $request->boolean('confirm_distinct')) {
            return back()->withInput()->with('duplicate_of', $twin->id);
        }

        // Recours + prestation créés ensemble ; droits refusés => rien n'est enregistré.
        $reasons = [];
        try {
            $p = DB::transaction(function () use ($member, $dependentId, $data, $provider, $request, $total, $stay, &$reasons) {
                $claim = CareClaim::create(['member_id' => $member->id, 'dependent_id' => $dependentId, 'opened_on' => $data['care_date'], 'status' => 'open']);
                $result = $this->capture->capture($claim, [
                    'act_type_id' => (int) $data['act_type_id'], 'provider_id' => $provider->id,
                    'care_date'   => $data['care_date'], 'total_minor' => $this->currency()->toMinor($total),
                    'emergency'   => $request->boolean('emergency') || (bool) $stay?->emergency, 'accident' => $request->boolean('accident'),
                ] + ($stay ? ['hospital_stay_id' => $stay->id] : []), $request->user(), 'provider');
                if (! $result['ok']) {
                    $reasons = $result['reasons'];
                    throw new \RuntimeException('rights_refused');
                }

                return $result['prestation'];
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== 'rights_refused') {
                throw $e;
            }

            return back()->withInput()->with('rights_block', $reasons);
        }

        return redirect()->to($stay ? route('portal.stays.show', $stay->id) : route('portal.claims'))->with('success', __(
            'Prise en charge n° :id déclarée. Part mutuelle : :mutual ; à régler par le patient : :patient. Elle sera validée par la mutuelle.',
            ['id' => $p->id, 'mutual' => $this->currency()->format($p->mutual_part_minor), 'patient' => $this->currency()->format($p->beneficiary_part_minor)]));
    }

    // ------------------------------------------------------------------ ruptures de stock (lot P5, 2026-12-14)

    /** Ruptures de stock de CET établissement + déclaration d'une nouvelle rupture. */
    public function stock(Request $request)
    {
        [$provider, $convention] = $this->context($request);
        abort_unless(StockOutageService::ready(), 404);

        return view('tenant.portal.stock', ['provider' => $provider, 'convention' => $convention,
            'open' => StockOutage::with('medicine')->where('care_provider_id', $provider->id)->where('status', 'open')->orderBy('started_on')->get(),
            'history' => StockOutage::with('medicine')->where('care_provider_id', $provider->id)->where('status', 'resolved')->orderByDesc('ended_on')->limit(30)->get(),
            'medicines' => \App\Models\Tenant\Medicine::orderBy('label')->get(['id', 'label', 'presentation'])]);
    }

    public function stockStore(Request $request, StockOutageService $stock)
    {
        [$provider] = $this->context($request, 'act');
        abort_unless(StockOutageService::ready(), 404);
        $d = $request->validate(['medicine_id' => ['required', 'integer'], 'started_on' => ['required', 'date'],
            'expected_on' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:200']]);
        try {
            $stock->declare($provider->id, (int) $d['medicine_id'], $d, $request->user());
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Rupture de stock déclarée. La mutuelle en est informée.'));
    }

    public function stockExpected(Request $request, int $outage, StockOutageService $stock)
    {
        [$provider] = $this->context($request);
        $o = $this->myOutage($provider->id, $outage);
        $d = $request->validate(['expected_on' => ['nullable', 'date']]);
        try {
            $stock->updateExpected($o, $d['expected_on'] ?? null);
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Retour prévu mis à jour.'));
    }

    public function stockResolve(Request $request, int $outage, StockOutageService $stock)
    {
        [$provider] = $this->context($request);
        $o = $this->myOutage($provider->id, $outage);
        $d = $request->validate(['ended_on' => ['required', 'date']]);
        try {
            $stock->resolve($o, $d['ended_on'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Médicament de nouveau disponible : rupture terminée.'));
    }

    private function myOutage(int $providerId, int $id): StockOutage
    {
        abort_unless(StockOutageService::ready(), 404);

        return StockOutage::whereKey($id)->where('care_provider_id', $providerId)->firstOrFail();
    }

    // ------------------------------------------------------------------ hospitalisation et séjour (lot P4, 2026-12-13)

    /** Séjours de CET établissement (en cours par défaut). */
    public function stays(Request $request)
    {
        [$provider, $convention] = $this->context($request);
        abort_unless(HospitalStayService::ready(), 404);
        $status = in_array($request->get('statut'), ['open', 'discharged', 'cancelled', 'all'], true) ? $request->get('statut') : 'open';
        $q = HospitalStay::with(['member', 'dependent'])->where('care_provider_id', $provider->id);
        if ($status !== 'all') {
            $q->where('status', $status);
        }

        return view('tenant.portal.stays', ['provider' => $provider, 'convention' => $convention, 'status' => $status,
            'stays' => $q->orderByDesc('admitted_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'openCount' => HospitalStay::where('care_provider_id', $provider->id)->where('status', 'open')->count()]);
    }

    public function stayCreate(Request $request, int $check)
    {
        [$provider, $convention] = $this->context($request, 'act');
        abort_unless(HospitalStayService::ready(), 404);
        $c = $this->usableCheck($request, $provider, $check);

        return view('tenant.portal.stay-create', ['provider' => $provider, 'convention' => $convention, 'check' => $c, 'member' => $c->member,
            'dependents' => $c->member->dependents()->where('status', 'active')->orderBy('first_name')->get(),
            'checkedDependent' => RightsCheck::hasIdentificationColumns() ? $c->dependent_id : null]);
    }

    public function stayStore(Request $request, int $check, HospitalStayService $stays)
    {
        [$provider] = $this->context($request, 'act');
        abort_unless(HospitalStayService::ready(), 404);
        $c = $this->usableCheck($request, $provider, $check);
        $d = $request->validate([
            'beneficiary' => ['required', 'string'],
            'kind'        => ['required', 'in:' . implode(',', array_keys(HospitalStay::KINDS))],
            'admitted_on' => ['required', 'date'],
            'emergency'   => ['nullable', 'boolean'],
        ]);
        $dependent = null;
        if ($d['beneficiary'] !== 'member') {
            $dependent = $c->member->dependents()->where('status', 'active')->whereKey((int) $d['beneficiary'])->first();
            abort_unless($dependent, 422, __('Bénéficiaire inconnu.'));
        }
        try {
            $stay = $stays->open($c->member, $dependent, $provider->id, $d + ['emergency' => $request->boolean('emergency')], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.stays.show', $stay->id)->with('success', __('Séjour :ref ouvert.', ['ref' => $stay->label()]));
    }

    public function stayShow(Request $request, int $stay, HospitalStayService $stays)
    {
        [$provider, $convention] = $this->context($request);
        $s = $this->myStay($provider->id, $stay);

        return view('tenant.portal.stay', ['provider' => $provider, 'convention' => $convention, 'stay' => $s,
            'totals' => $stays->totals($s), 'currency' => $this->currency(),
            'prestations' => $s->prestations()->with('actType')->orderBy('care_date')->orderBy('id')->get(),
            'acts' => ActType::orderBy('label')->get(),
            'declareProblem' => $s->status === 'cancelled' ? __('Ce séjour a été annulé.')
                : ($s->discharged_on && $s->discharged_on->lt(now()->startOfDay()->subDays(HospitalStayService::DECLARE_AFTER_DISCHARGE_DAYS))
                    ? __('Plus de 30 jours après la sortie : les soins de ce séjour se déclarent auprès de la mutuelle.') : null),
            'canAct' => \App\Support\TenantAccess::can('portal.stays.declare', $request->user())]);
    }

    /** Soins d'un séjour : même personne, même établissement, datés pendant le séjour. */
    public function stayDeclare(Request $request, int $stay, HospitalStayService $stays)
    {
        [$provider] = $this->context($request, 'act');
        $s = $this->myStay($provider->id, $stay);
        $data = $request->validate([
            'act_type_id' => ['required', 'integer'],
            'care_date'   => ['required', 'date', 'before_or_equal:today'],
            'total'       => ['required', 'string', 'max:20'],
        ], ['care_date.before_or_equal' => __('La date des soins ne peut pas être dans le futur.')]);
        abort_unless(ActType::whereKey($data['act_type_id'])->exists(), 422, __('Acte inconnu.'));
        if ($problem = $stays->attachProblem($s, (int) $s->member_id, $s->dependent_id ? (int) $s->dependent_id : null, $provider->id, $data['care_date'])) {
            return back()->withInput()->with('error', $problem);
        }

        return $this->declareCare($request, $provider, $s->member, $s->dependent_id ? (int) $s->dependent_id : null, $data, $s);
    }

    public function stayDischarge(Request $request, int $stay, HospitalStayService $stays)
    {
        [$provider] = $this->context($request);
        $s = $this->myStay($provider->id, $stay);
        $d = $request->validate(['discharged_on' => ['required', 'date']]);
        try {
            $stays->discharge($s, $d['discharged_on'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Sortie enregistrée.'));
    }

    public function stayCancel(Request $request, int $stay, HospitalStayService $stays)
    {
        [$provider] = $this->context($request);
        $s = $this->myStay($provider->id, $stay);
        $d = $request->validate(['note' => ['required', 'string', 'max:300']]);
        try {
            $stays->cancel($s, $d['note'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Séjour annulé.'));
    }

    private function myStay(int $providerId, int $id): HospitalStay
    {
        abort_unless(HospitalStayService::ready(), 404);

        return HospitalStay::with(['member', 'dependent'])->whereKey($id)->where('care_provider_id', $providerId)->firstOrFail();
    }

    // ------------------------------------------------------------------ accords préalables (2026-11-19)

    /** Mes demandes d'accord préalable (cet établissement seulement) et leurs décisions. */
    public function preauths(Request $request)
    {
        [$provider, $convention] = $this->context($request);

        return view('tenant.portal.preauths', [
            'provider' => $provider, 'convention' => $convention, 'currency' => $this->currency(),
            'items' => \App\Models\Tenant\Preauthorization::with(['member', 'dependent', 'actType'])->where('provider_id', $provider->id)
                ->latest('id')->paginate(25),
        ]);
    }

    public function preauthCreate(Request $request, int $check)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);

        return view('tenant.portal.preauth-create', [
            'provider' => $provider, 'check' => $c, 'member' => $c->member, 'currency' => $this->currency(),
            'dependents' => $c->member->dependents()->where('status', 'active')->orderBy('first_name')->get(),
            'acts' => ActType::orderBy('label')->get(),
            'checkedDependent' => RightsCheck::hasIdentificationColumns() ? $c->dependent_id : null,
        ]);
    }

    public function preauthStore(Request $request, int $check, \App\Services\Tenant\PreauthorizationService $service)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);
        $member = $c->member;
        $data = $request->validate([
            'beneficiary'   => ['required', 'string'],
            'act_type_id'   => ['required', 'integer'],
            'planned_on'    => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addYear()->toDateString()],
            'total'         => ['required', 'string', 'max:20'],
            'clinical_info' => ['nullable', 'string', 'max:2000'],
        ], ['planned_on.after_or_equal' => __('La date prévue ne peut pas être passée. Une urgence se déclare directement (régularisation ensuite).')]);
        abort_unless(ActType::whereKey($data['act_type_id'])->exists(), 422, __('Acte inconnu.'));
        $dependent = null;
        if ($data['beneficiary'] !== 'member') {
            $dependent = $member->dependents()->where('status', 'active')->whereKey((int) $data['beneficiary'])->first();
            abort_unless($dependent, 422, __('Bénéficiaire inconnu.'));
        }
        $total = $this->amount($data['total']);
        if ($total <= 0) {
            return back()->withInput()->withErrors(['total' => __('Indiquez le montant prévu des soins.')]);
        }
        $p = $service->request([
            'member' => $member, 'dependent' => $dependent, 'provider_id' => $provider->id, 'act_type_id' => (int) $data['act_type_id'],
            'planned_on' => $data['planned_on'], 'estimated_minor' => $this->currency()->toMinor($total), 'clinical_info' => $data['clinical_info'] ?? null,
        ], $request->user(), 'provider');

        return redirect()->route('portal.preauth')->with('success', __('Demande d’accord préalable n° :id envoyée à la mutuelle. Vous verrez sa décision ici.', ['id' => $p->id]));
    }

    public function preauthCancel(Request $request, int $preauth, \App\Services\Tenant\PreauthorizationService $service)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $p = \App\Models\Tenant\Preauthorization::whereKey($preauth)->where('provider_id', $provider->id)->firstOrFail();
        try {
            $service->cancel($p, $request->user());
        } catch (\App\Services\AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Demande retirée.'));
    }

    // ------------------------------------------------------------------ pharmacie (2026-11-19)

    /** Délivrance d'une ordonnance : n° d'ordonnance, prescripteur, médicaments délivrés. */
    public function pharmacy(Request $request, int $check)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);

        return view('tenant.portal.pharmacy', [
            'provider' => $provider, 'check' => $c, 'member' => $c->member, 'currency' => $this->currency(),
            'dependents' => $c->member->dependents()->where('status', 'active')->orderBy('first_name')->get(),
            'acts' => ActType::orderBy('label')->get(),
            'pharmacyActs' => ActType::whereIn('service_category_id', \App\Models\Tenant\ServiceCategory::where('family', 'pharmacy')->pluck('id'))->pluck('id')->all(),
            'medicines' => \App\Models\Tenant\Medicine::orderBy('label')->get(['id', 'label', 'presentation', 'eligible', 'excluded', 'max_quantity']),
            'checkedDependent' => RightsCheck::hasIdentificationColumns() ? $c->dependent_id : null,
            'validity' => \App\Models\Tenant\MutualSetting::int('prescription_validity_days'),
        ]);
    }

    public function pharmacyStore(Request $request, int $check, \App\Services\Tenant\PharmacyService $pharmacy)
    {
        [$provider, $convention] = $this->context($request, 'act');
        $c = $this->usableCheck($request, $provider, $check);
        $member = $c->member;
        $data = $request->validate([
            'beneficiary'      => ['required', 'string'],
            'act_type_id'      => ['required', 'integer'],
            'reference'        => ['required', 'string', 'max:60'],
            'prescriber'       => ['required', 'string', 'max:160'],
            'prescribed_on'    => ['required', 'date', 'before_or_equal:today'],
            'renewals_allowed' => ['nullable', 'integer', 'between:0,12'],
            'lines'            => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.medicine_id' => ['nullable', 'integer'],
            'lines.*.prescribed'  => ['nullable', 'integer', 'min:1', 'max:9999'],
            'lines.*.dispensed'   => ['nullable', 'integer', 'min:1', 'max:9999'],
            'lines.*.unit_price'  => ['nullable', 'string', 'max:20'],
        ], [
            'reference.required' => __('Indiquez le numéro de l’ordonnance.'), 'prescriber.required' => __('Indiquez le prescripteur.'),
            'prescribed_on.before_or_equal' => __('La date de l’ordonnance ne peut pas être dans le futur.'),
        ]);
        abort_unless(ActType::whereKey($data['act_type_id'])->exists(), 422, __('Acte inconnu.'));
        $dependent = null;
        if ($data['beneficiary'] !== 'member') {
            $dependent = $member->dependents()->where('status', 'active')->whereKey((int) $data['beneficiary'])->first();
            abort_unless($dependent, 422, __('Bénéficiaire inconnu.'));
        }
        $lines = [];
        foreach ($data['lines'] as $l) {
            if (empty($l['medicine_id'])) {
                continue;   // ligne vide du formulaire
            }
            if (empty($l['prescribed']) || empty($l['dispensed']) || ($l['unit_price'] ?? '') === '') {
                return back()->withInput()->withErrors(['lines' => __('Pour chaque médicament, indiquez la quantité prescrite, la quantité délivrée et le prix unitaire.')]);
            }
            $lines[] = ['medicine_id' => (int) $l['medicine_id'], 'quantity_prescribed' => (int) $l['prescribed'], 'quantity_dispensed' => (int) $l['dispensed'],
                'unit_price_minor' => $this->currency()->toMinor($this->amount($l['unit_price']))];
        }
        try {
            $res = $pharmacy->dispense($member, $dependent, $provider->id, (int) $data['act_type_id'], [
                'reference' => $data['reference'], 'prescriber' => $data['prescriber'], 'prescribed_on' => $data['prescribed_on'],
                'renewals_allowed' => (int) ($data['renewals_allowed'] ?? 0),
            ], $lines, $request->user(), 'provider', $request->boolean('emergency'));
        } catch (\App\Services\AccountingRefusal $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }
        if (! $res['ok']) {
            return back()->withInput()->with('rights_block', $res['reasons']);
        }
        $p = $res['prestation'];

        return redirect()->route('portal.claims')->with('success', $res['excluded'] > 0
            ? __('Délivrance enregistrée (prise en charge n° :id). Part mutuelle : :mutual ; à régler par le patient : :patient (dont :excluded de médicaments non pris en charge). Elle sera validée par la mutuelle.',
                ['id' => $p->id, 'mutual' => $this->currency()->format($p->mutual_part_minor), 'patient' => $this->currency()->format($p->beneficiary_part_minor), 'excluded' => $this->currency()->format($res['excluded'])])
            : __('Délivrance enregistrée (prise en charge n° :id). Part mutuelle : :mutual ; à régler par le patient : :patient. Elle sera validée par la mutuelle.',
                ['id' => $p->id, 'mutual' => $this->currency()->format($p->mutual_part_minor), 'patient' => $this->currency()->format($p->beneficiary_part_minor)]));
    }

    public function claims(Request $request)
    {
        [$provider, $convention] = $this->context($request);
        $status = in_array($request->get('statut'), ['captured', 'validated', 'rejected'], true) ? $request->get('statut') : null;

        return view('tenant.portal.claims', [
            'provider' => $provider, 'convention' => $convention, 'status' => $status, 'currency' => $this->currency(),
            'items' => Prestation::with(['careClaim.member', 'careClaim.dependent', 'actType'])->where('provider_id', $provider->id)
                ->when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(25)->withQueryString(),
            'counts' => Prestation::where('provider_id', $provider->id)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function invoices(Request $request, ProviderBillingService $billing)
    {
        [$provider, $convention] = $this->context($request);
        // Prestations VALIDÉES de cet établissement, pas encore facturées (ou rejetées sur une
        // facture précédente : renvoi possible après correction). Phase 5 (2026-11-26).
        $billable = $billing->billable($provider->id)->with(['careClaim.member', 'careClaim.dependent', 'actType'])
            ->orderBy('care_date')->orderBy('id')->limit(ProviderBillingService::MAX_LINES)->get();
        $q = ProviderInvoice::where('provider_id', $provider->id)->with('careClaim.member');
        if (ProviderBillingService::ready()) {
            $q->withCount(['lines', 'lines as rejected_lines_count' => fn ($l) => $l->where('status', 'rejected')]);
        }

        return view('tenant.portal.invoices', [
            'provider' => $provider, 'convention' => $convention, 'currency' => $this->currency(),
            'invoices' => $q->latest('id')->paginate(25),
            'billable' => $billable,
            'resend'   => $billing->previousRejections($billable->pluck('id')->all()),
            'ready'    => ProviderBillingService::ready(),
        ]);
    }

    /** Bordereau : plusieurs prestations validées en une facture (phase 5, 2026-11-26). */
    public function storeBatch(Request $request, ProviderBillingService $billing)
    {
        [$provider] = $this->context($request, 'bill');
        abort_unless(ProviderBillingService::ready(), 404);
        $data = $request->validate([
            'prestations' => ['required', 'array', 'min:1', 'max:' . ProviderBillingService::MAX_LINES], 'prestations.*' => ['integer'],
            'provider_reference' => ['nullable', 'string', 'max:60'],
        ] + InvoiceDocumentService::rules(), InvoiceDocumentService::messages() + ['prestations.required' => __('Cochez au moins une prestation à facturer.')]);
        try {
            $inv = $billing->submit($provider->id, $data['prestations'], $request->user(), $data['provider_reference'] ?? null, $request->file('document'), 'batch');
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.invoices.show', $inv->id)->with('success', __('Facture :ref transmise à la mutuelle (:amount). Elle sera contrôlée ligne par ligne ; le paiement est fait par la mutuelle, hors de la plateforme.',
            ['ref' => $inv->reference, 'amount' => $this->currency()->format($inv->amount_minor)]));
    }

    /** Une prise en charge entière (ancien bouton conservé) : même circuit, une facture à lignes. */
    public function requestPayment(Request $request, int $claim, InvoiceDocumentService $docs, ProviderBillingService $billing)
    {
        [$provider, $convention] = $this->context($request, 'bill');
        $data = $request->validate(['provider_reference' => ['nullable', 'string', 'max:60']] + InvoiceDocumentService::rules(), InvoiceDocumentService::messages());
        $c = CareClaim::findOrFail($claim);

        if (! ProviderBillingService::ready()) {
            return $this->legacyRequestPayment($request, $provider, $c, $data, $docs);
        }
        $ids = $billing->billable($provider->id)->where('care_claim_id', $c->id)->pluck('id')->all();
        abort_if(! $ids, 422, __('Cette prise en charge est déjà facturée, ou n’a aucune prestation validée à facturer.'));
        try {
            $inv = $billing->submit($provider->id, $ids, $request->user(), $data['provider_reference'] ?? null, $request->file('document'), 'claim');
        } catch (AccountingRefusal $e) {
            abort(422, $e->getMessage());
        }

        return back()->with('success', __('Demande de paiement :ref transmise à la mutuelle (:amount). Le paiement est fait par la mutuelle, hors de la plateforme.', ['ref' => $inv->reference, 'amount' => $this->currency()->format($inv->amount_minor)]));
    }

    /** Détail d'une facture : lignes, motifs des rejets, historique, paiement ; imprimable (bordereau). */
    public function showInvoice(Request $request, int $invoice)
    {
        [$provider, $convention] = $this->context($request);
        $inv = ProviderInvoice::where('provider_id', $provider->id)->findOrFail($invoice);
        $ready = ProviderBillingService::ready();

        return view('tenant.portal.invoice', [
            'provider' => $provider, 'convention' => $convention, 'currency' => $this->currency(), 'inv' => $inv,
            'lines'  => $ready ? $inv->lines()->with(['prestation.actType', 'prestation.careClaim.member', 'prestation.careClaim.dependent'])->orderBy('care_date')->orderBy('id')->get() : collect(),
            'events' => $ready ? $inv->events()->get() : collect(),
            // Messagerie et réclamations sur cette facture (lot P1, 2026-12-10)
            'threads' => \App\Services\Tenant\CaseThreadService::ready()
                ? \App\Models\Tenant\CaseThread::where('care_provider_id', $provider->id)->where('subject_type', 'invoice')->where('subject_id', $inv->id)->latest('id')->get()
                : collect(),
            'hasOpenDispute' => \App\Services\Tenant\CaseThreadService::ready() && \App\Models\Tenant\CaseThread::where('subject_type', 'invoice')
                ->where('subject_id', $inv->id)->where('kind', 'dispute')->whereIn('status', \App\Models\Tenant\CaseThread::ACTIVE)->exists(),
        ]);
    }

    // --- Messagerie par dossier et réclamation sur facture (écosystème, phase 3, lot P1 — 2026-12-10) ---
    // L'établissement ne voit et n'écrit que sur SES factures. La messagerie reste ouverte même si la
    // convention est suspendue (contester une décision doit rester possible).

    public function cases(Request $request)
    {
        [$provider, $convention] = $this->context($request);
        abort_unless(\App\Services\Tenant\CaseThreadService::ready(), 404);
        $threads = \App\Models\Tenant\CaseThread::where('care_provider_id', $provider->id)
            ->orderByDesc('provider_unread')->orderByDesc('last_message_at')->paginate(25);
        $invoices = ProviderInvoice::whereIn('id', $threads->pluck('subject_id'))->get()->keyBy('id');

        return view('tenant.portal.cases', ['provider' => $provider, 'convention' => $convention, 'threads' => $threads, 'invoices' => $invoices]);
    }

    public function caseStore(Request $request, int $invoice, \App\Services\Tenant\CaseThreadService $cases)
    {
        [$provider] = $this->context($request);
        abort_unless(\App\Services\Tenant\CaseThreadService::ready(), 404);
        $inv = ProviderInvoice::where('provider_id', $provider->id)->findOrFail($invoice);
        $data = $request->validate([
            'kind' => ['required', 'in:message,dispute'],
            'category' => ['nullable', 'in:' . implode(',', array_keys(\App\Models\Tenant\CaseThread::CATEGORIES))],
            'disputed' => ['nullable', 'numeric', 'min:0'],
            'body' => ['required', 'string', 'max:' . \App\Services\Tenant\CaseThreadService::MAX_BODY],
        ]);
        $disputed = ($data['disputed'] ?? null) !== null && (float) $data['disputed'] > 0 ? $this->currency()->toMinor((float) $data['disputed']) : null;
        try {
            $t = $cases->open($provider->id, $inv, $data['kind'], $data['category'] ?? null, $disputed, $data['body'], $request->user());
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.cases.show', $t->id)->with('success', $t->isDispute()
            ? __('Réclamation :ref envoyée à la mutuelle.', ['ref' => $t->label()])
            : __('Message envoyé à la mutuelle.'));
    }

    public function caseShow(Request $request, int $case, \App\Services\Tenant\CaseThreadService $cases)
    {
        [$provider, $convention] = $this->context($request);
        $t = $this->myCase($provider->id, $case);
        $cases->markRead($t, 'provider');

        return view('tenant.portal.case', ['provider' => $provider, 'convention' => $convention, 'currency' => $this->currency(),
            't' => $t, 'messages' => $t->messages()->get(), 'inv' => ProviderInvoice::find($t->subject_id)]);
    }

    public function caseReply(Request $request, int $case, \App\Services\Tenant\CaseThreadService $cases)
    {
        [$provider] = $this->context($request);
        $t = $this->myCase($provider->id, $case);
        $data = $request->validate(['body' => ['required', 'string', 'max:' . \App\Services\Tenant\CaseThreadService::MAX_BODY]]);
        try {
            $cases->reply($t, 'provider', $request->user(), $data['body']);
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Message envoyé à la mutuelle.'));
    }

    public function caseWithdraw(Request $request, int $case, \App\Services\Tenant\CaseThreadService $cases)
    {
        [$provider] = $this->context($request);
        $t = $this->myCase($provider->id, $case);
        try {
            $cases->withdraw($t, $request->user());
        } catch (AccountingRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Réclamation retirée.'));
    }

    private function myCase(int $providerId, int $id): \App\Models\Tenant\CaseThread
    {
        abort_unless(\App\Services\Tenant\CaseThreadService::ready(), 404);

        return \App\Models\Tenant\CaseThread::where('care_provider_id', $providerId)->findOrFail($id);
    }

    /** Export CSV des lignes facturées par cet établissement (tableur, rapprochement des paiements). */
    public function exportInvoices(Request $request)
    {
        [$provider] = $this->context($request);
        abort_unless(ProviderBillingService::ready(), 404);
        $cur = $this->currency();
        $amount = fn ($v) => number_format(((int) $v) / (10 ** $cur->minor_unit), $cur->minor_unit, ',', '');
        $lines = \App\Models\Tenant\ProviderInvoiceLine::with(['invoice', 'prestation.careClaim.member', 'prestation.careClaim.dependent'])
            ->whereHas('invoice', fn ($q) => $q->where('provider_id', $provider->id))->orderBy('provider_invoice_id')->orderBy('id')->get();

        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [__('Facture'), __('Votre réf.'), __('Envoyée le'), __('État de la facture'), __('Prestation n°'), __('Date des soins'), __('Bénéficiaire'), __('Code adhérent'),
            __('Montant'), __('Devise'), __('État de la ligne'), __('Motif'), __('Payée le'), __('Réf. du paiement')], ';');
        foreach ($lines as $l) {
            $i = $l->invoice;
            $claim = $l->prestation?->careClaim;
            $who = $claim?->dependent ? trim($claim->dependent->last_name . ' ' . $claim->dependent->first_name) : trim(($claim?->member?->last_name ?? '') . ' ' . ($claim?->member?->first_name ?? ''));
            fputcsv($out, [$i?->label(), $i?->provider_reference, $i?->created_at?->format('d/m/Y'), __(ProviderInvoice::STATUSES[$i?->status] ?? $i?->status),
                $l->prestation_id, $l->care_date?->format('d/m/Y'), $who, $claim?->member?->member_code, $amount($l->amount_minor), $cur->code,
                __(\App\Models\Tenant\ProviderInvoiceLine::STATUSES[$l->status] ?? $l->status), $l->decision_note, $i?->paid_on?->format('d/m/Y'), $i?->payment_reference], ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mes-factures-' . now()->format('Ymd') . '.csv"',
        ])->setPrivate();
    }

    /** Joindre (ou remplacer) la facture PDF tant que la mutuelle n'a pas payé. */
    public function attachDocument(Request $request, int $invoice, InvoiceDocumentService $docs, ProviderBillingService $billing)
    {
        [$provider, $convention] = $this->context($request, 'bill');
        $inv = ProviderInvoice::where('provider_id', $provider->id)->findOrFail($invoice);
        abort_unless(in_array($inv->status, ['captured', 'processed'], true), 422, __('Cette facture est déjà en paiement : la pièce ne se modifie plus.'));
        $request->validate(['document' => ['required', ...InvoiceDocumentService::rules()['document']]], InvoiceDocumentService::messages() + ['document.required' => __('Choisissez le fichier PDF de la facture.')]);
        $docs->attach($inv, $request->file('document'));
        $billing->event($inv, 'document', $request->user()->id);

        return back()->with('success', __('Facture PDF jointe à la demande :label.', ['label' => $inv->label()]));
    }

    /** Ancien circuit (mutuelle pas encore migrée) : une facture par prise en charge, sans ligne. */
    private function legacyRequestPayment(Request $request, CareProvider $provider, CareClaim $c, array $data, InvoiceDocumentService $docs)
    {
        $amount = DB::transaction(function () use ($provider, $c, $request, $data, $docs) {
            CareClaim::whereKey($c->id)->lockForUpdate()->first();
            abort_if(ProviderInvoice::where('provider_id', $provider->id)->where('care_claim_id', $c->id)->exists(), 422, __('Cette prise en charge est déjà facturée.'));
            $amount = (int) $c->prestations()->where('provider_id', $provider->id)->where('status', 'validated')->sum('mutual_part_minor');
            abort_if($amount <= 0, 422, __('Aucune prestation validée à facturer.'));
            $invoice = ProviderInvoice::create([
                'provider_id' => $provider->id, 'care_claim_id' => $c->id, 'amount_minor' => $amount, 'status' => 'captured',
                'captured_by' => $request->user()->id, 'provider_reference' => $data['provider_reference'] ?? null,
            ]);
            if ($request->hasFile('document')) {
                $docs->attach($invoice, $request->file('document'));
            }

            return $amount;
        });

        return back()->with('success', __('Demande de paiement transmise à la mutuelle (:amount). Le paiement est fait par la mutuelle, hors de la plateforme.', ['amount' => $this->currency()->format($amount)]));
    }

    /** Le prestataire retélécharge la pièce de SA facture. */
    public function document(Request $request, int $invoice, InvoiceDocumentService $docs)
    {
        [$provider] = $this->context($request);

        return $docs->download(ProviderInvoice::where('provider_id', $provider->id)->findOrFail($invoice));
    }

    // ---

    /**
     * Prestataire représenté par le compte connecté et sa convention.
     *  - 'read' : consultation de son historique (toujours possible) ;
     *  - 'act'  : vérifier, déclarer => convention EN VIGUEUR et établissement actif ;
     *  - 'bill' : facturer des soins DÉJÀ validés => convention non désactivée par la mutuelle et
     *             établissement actif, même si sa date de fin est passée (2026-11-15 : des soins
     *             faits pendant la convention restent facturables après son échéance).
     * Les vues reçoivent $portal = ['act' => bool, 'bill' => bool] (aucun bouton inutilisable).
     *
     * @return array{0:CareProvider,1:ProviderConvention}
     */
    private function context(Request $request, string $mode = 'read'): array
    {
        $user = $request->user();
        $provider = $user->care_provider_id ? CareProvider::on('central')->find($user->care_provider_id) : null;
        $convention = ProviderConvention::forProvider($provider?->id);
        abort_unless($provider && $convention, 403, __('Ce compte n’est rattaché à aucun prestataire conventionné. Contactez la mutuelle.'));

        $canAct = $provider->active !== false && $convention->inForce();
        $canBill = $provider->active !== false && (bool) $convention->active;
        // Compte ouvert depuis l'espace prestataire central (2026-11-16) : les boutons suivent aussi
        // les droits de la personne dans son établissement (la route est déjà contrôlée par TenantAccess).
        $state = [
            'act'     => $canAct,
            'bill'    => $canBill && \App\Support\TenantAccess::can('portal.invoices.store', $user),
            'declare' => \App\Support\TenantAccess::can('portal.declare', $user),
            'space'   => $user->provider_account_id ? rtrim((string) config('app.url'), '/') . '/espace-prestataire' : null,
        ];
        view()->share('portal', $state);
        abort_if($mode === 'act' && ! $canAct, 403, __('La convention de votre établissement avec la mutuelle n’est pas en vigueur. Contactez la mutuelle.'));
        abort_if($mode === 'bill' && ! $canBill, 403, __('La convention de votre établissement a été suspendue par la mutuelle : la facturation en ligne est fermée. Contactez la mutuelle.'));

        return [$provider, $convention];
    }

    /** Vérification positive, faite par CE compte pour CE prestataire, il y a moins de 12 heures. */
    private function usableCheck(Request $request, CareProvider $provider, int $check): RightsCheck
    {
        $c = RightsCheck::with('member')->whereKey($check)->where('user_id', $request->user()->id)
            ->where('care_provider_id', $provider->id)->where('ok', true)->whereNotNull('member_id')->first();
        abort_unless($c, 404);
        abort_if($c->created_at->lt(now()->subHours(self::CHECK_HOURS)), 410, __('Cette vérification a expiré : vérifiez de nouveau les droits de l’adhérent.'));

        return $c;
    }

    /** Données communes de la page « Vérifier les droits ». */
    private function baseData(Request $request, CareProvider $provider, ProviderConvention $convention): array
    {
        return [
            'provider' => $provider, 'convention' => $convention, 'currency' => $this->currency(),
            'recent'   => RightsCheck::with(RightsCheck::hasIdentificationColumns() ? ['member', 'dependent'] : ['member'])
                ->where('care_provider_id', $provider->id)->where('user_id', $request->user()->id)->latest('id')->limit(8)->get(),
            // Code transmis depuis l'espace prestataire central (recherche par code ou QR), à confirmer d'un clic.
            'prefill'  => $request->session()->get('portal_prefill'),
        ];
    }

    /** Vérifie les droits d'un bénéficiaire identifié (ou non) et journalise la vérification. */
    private function runCheck(Request $request, CareProvider $provider, ProviderConvention $convention, ?Member $member, ?Dependent $dependent, string $method, bool $invalidCard = false)
    {
        $extra = RightsCheck::hasIdentificationColumns() ? ['dependent_id' => $dependent?->id, 'method' => $method] : [];
        if (! $member) {
            $reasons = [$invalidCard ? 'invalid_card' : 'unknown_member'];
            $check = RightsCheck::create(['user_id' => $request->user()->id, 'care_provider_id' => $provider->id, 'member_id' => null,
                'ok' => false, 'reasons' => $reasons, 'created_at' => now()] + $extra);

            return $this->resultView($request, $provider, $convention, ['ok' => false, 'reasons' => $reasons, 'member' => null, 'dependent' => null, 'check' => $check]);
        }

        $version = $this->capture->versionFor($member, now()->toDateString());
        $verdict = $version
            ? $this->rights->verify($member, $version->guarantee_id, now()->toDateString(), null, $provider->id)
            : ['ok' => false, 'reasons' => ['no_active_guarantee']];
        // Un ayant droit retiré de l'adhésion n'a plus de droits, même si l'adhérent en a.
        if ($dependent && $dependent->status !== 'active') {
            $verdict = ['ok' => false, 'reasons' => array_values(array_unique([...$verdict['reasons'], 'dependent_removed']))];
        }

        $check = RightsCheck::create(['user_id' => $request->user()->id, 'care_provider_id' => $provider->id, 'member_id' => $member->id,
            'ok' => $verdict['ok'], 'reasons' => $verdict['reasons'], 'created_at' => now()] + $extra);
        $request->session()->forget('portal_prefill');

        return $this->resultView($request, $provider, $convention, $verdict + ['member' => $member, 'dependent' => $dependent, 'check' => $check]);
    }

    /** Verdict d'une vérification déjà journalisée (pour réafficher la fiche avec une estimation). */
    private function verdictFor(RightsCheck $c): array
    {
        return ['ok' => (bool) $c->ok, 'reasons' => (array) $c->reasons, 'member' => $c->member,
            'dependent' => RightsCheck::hasIdentificationColumns() && $c->dependent_id ? Dependent::find($c->dependent_id) : null, 'check' => $c];
    }

    private function resultView(Request $request, CareProvider $provider, ProviderConvention $convention, array $result, ?array $estimate = null)
    {
        $coverage = app(CoverageService::class);
        $member = $result['member'] ?? null;
        $dependent = $result['dependent'] ?? null;
        $situation = $member ? $coverage->situation($member, $dependent, $provider->id) : null;
        $result['status'] = RightsStatus::of($result['reasons'], $member, $dependent, (bool) ($situation['pending_subscription'] ?? false));
        $result['situation'] = $situation;
        $result['last'] = $member ? $coverage->lastCheck($result['check']) : null;
        // Historique : seulement les prises en charge de CET établissement, et seulement si le rôle le permet.
        $result['history'] = $member && \App\Support\TenantAccess::can('portal.claims', $request->user()) ? $coverage->history($member, $dependent, $provider->id) : null;

        return view('tenant.portal.index', $this->baseData($request, $provider, $convention) + [
            'result' => $result, 'search' => null, 'estimate' => $estimate,
            'acts' => $result['ok'] ? ActType::orderBy('label')->get(['id', 'label']) : collect(),
        ]);
    }
}
