@php
  use App\Support\OrganizationAccess;
  $fed = $org->type === 'federation';
  $place = collect([$org->city, $org->region, $org->country?->name])->filter()->implode(', ');
@endphp
<x-layouts.organization title="{{ __('Tableau de bord') }}">
  <x-tenant.hero icon="chart" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ $org->name }}@if($org->short_name) ({{ $org->short_name }})@endif</x-slot:title>
    <x-slot:subtitle>@if($fed && $org->level){{ __(\App\Models\Central\Organization::LEVELS[$org->level] ?? $org->level) }} · @endif{{ $place ?: __('Localisation non renseignée') }} — {{ __('votre rôle : :role', ['role' => OrganizationAccess::current()->roleLabel()]) }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3">
    @if ($fed)
      <x-tenant.kpi label="{{ __('Mutuelles affiliées') }}" :value="$affiliated" icon="library" tone="leaf" hint="{{ __('Affiliations acceptées par chaque mutuelle') }}"/>
      <x-tenant.kpi label="{{ __('Affiliations en attente') }}" :value="$requested" icon="history" tone="amber" hint="{{ __('En attente de l’accord de la mutuelle') }}"/>
    @endif
    @if ($partner)
      <x-tenant.kpi label="{{ __('Visites du lien (30 jours)') }}" :value="$partner['visits_30']" icon="globe" tone="leaf" hint="{{ __('Une visite par navigateur et par jour') }}"/>
      <x-tenant.kpi label="{{ __('Demandes de démonstration') }}" :value="$partner['leads']" icon="inbox" tone="violet" hint="{{ __(':n sur les 30 derniers jours', ['n' => $partner['leads_30']]) }}"/>
    @endif
    @if ($hr)
      <x-tenant.kpi label="{{ __('Salariés couverts') }}" :value="$hr['workers']['covered']" icon="check" tone="leaf" hint="{{ __('sur :n salarié(s) rattaché(s)', ['n' => $hr['workers']['active']]) }}"/>
      <x-tenant.kpi label="{{ __('Couverture suspendue') }}" :value="$hr['workers']['suspended']" icon="alert" tone="amber" hint="{{ __('Cotisations en retard ou adhésion suspendue') }}"/>
      <x-tenant.kpi label="{{ __('Demandes en attente') }}" :value="$hr['requests']['pending']" icon="inbox" tone="violet" hint="{{ __('Ajouts et retraits à traiter par les mutuelles') }}"/>
      <x-tenant.kpi label="{{ __('Appels en retard') }}" :value="$hr['calls_overdue']" icon="wallet" tone="red" hint="{{ __('Date limite passée, reste à régler') }}"/>
    @endif
    <x-tenant.kpi label="{{ __('Membres de l’équipe') }}" :value="$team" icon="users" tone="brand" hint="{{ __('Accès actifs à cet espace') }}"/>
  </div>

  <x-tenant.panel class="mt-6 p-6">
    <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Ce que contient cet espace aujourd’hui') }}</h2>
    @if ($fed)
      <p class="mt-1 text-sm text-ink/60">{{ __('La liste de vos mutuelles affiliées et la gestion de votre équipe. Les affiliations sont demandées par l’équipe MX-CONNECT et ne deviennent effectives qu’avec l’accord de chaque mutuelle.') }}</p>
      <p class="mt-2 text-sm text-ink/60">{{ __('Les indicateurs du réseau rassemblent les chiffres agrégés de vos mutuelles (adhésions, cotisations, prestations, sinistralité), sans aucune donnée individuelle d’adhérent. Une mutuelle de moins de :n adhérents n’y est pas chiffrée.', ['n' => \App\Services\Organization\FederationIndicatorsService::THRESHOLD]) }}</p>
      <div class="mt-4 flex flex-wrap gap-2">
        @if (OrganizationAccess::can('org.indicators'))<a href="{{ route('org.indicators') }}" class="inline-block rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Voir les indicateurs du réseau') }}</a>@endif
        @if (OrganizationAccess::can('org.mutuals'))<a href="{{ route('org.mutuals') }}" class="inline-block rounded-md border border-ink/15 px-4 py-2 text-sm font-semibold text-ink/80 hover:bg-mist">{{ __('Voir les mutuelles affiliées') }}</a>@endif
      </div>
    @elseif ($org->type === 'partner')
      <p class="mt-1 text-sm text-ink/60">{{ __('Votre code partenaire, votre lien de recommandation et le suivi des visites et des demandes de démonstration qu’il a apportées. Les conditions de votre partenariat (rémunération comprise) sont celles de votre contrat signé avec ARAILD.') }}</p>
      <div class="mt-4 flex flex-wrap gap-2">
        @if (OrganizationAccess::can('org.partner'))<a href="{{ route('org.partner') }}" class="inline-block rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Voir mon code et mon lien') }}</a>@endif
      </div>
    @else
      <p class="mt-1 text-sm text-ink/60">{{ __('Vos contrats collectifs auprès de vos mutuelles partenaires : salariés couverts, statut de couverture, parts de cotisation, demandes d’ajout et de retrait, appels de cotisation groupés.') }}</p>
      <div class="mt-4 flex flex-wrap gap-2">
        @if (OrganizationAccess::can('org.hr'))<a href="{{ route('org.hr') }}" class="inline-block rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Voir le tableau de bord RH') }}</a>@endif
        @if (OrganizationAccess::can('org.contracts'))<a href="{{ route('org.contracts') }}" class="inline-block rounded-md border border-ink/15 px-4 py-2 text-sm font-semibold text-ink/80 hover:bg-mist">{{ __('Voir les contrats et salariés') }}</a>@endif
      </div>
    @endif
  </x-tenant.panel>
  @if (\App\Services\MonthlyReportService::ready() && in_array($org->type, ['federation', 'employer'], true) && ($m = \App\Support\OrganizationAccess::current()))
    @include('partials.monthly-report', ['sub' => \App\Services\MonthlyReportService::find('organization', (string) $m->organization_id, (int) $m->id),
      'email' => auth('org')->user()->email, 'toggle' => route('org.reports.subscription'), 'test' => route('org.reports.subscription.test'),
      'what' => $org->type === 'federation' ? __('Les indicateurs du réseau de l’année à date (mutuelles, adhérents, cotisations, prise en charge).') : __('Le tableau de bord RH de l’année à date (salariés couverts, demandes, appels de cotisation).')])
  @endif
</x-layouts.organization>
