{{-- Renouvellements à venir (écosystème, phase 3, lot P3, 2026-12-12) : tout est dérivé des données réelles. --}}
<x-layouts.tenant :title="__('Renouvellements à venir')">
  @php
    $chip = fn ($on) => $on ? 'rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white' : 'rounded-full border border-ink/15 bg-white px-3 py-1 text-xs text-ink/70 hover:bg-mist';
    $linkedCount = $dues->where('linked', true)->count();
    $pending = $dues->filter(fn ($r) => $r->linked && $r->to_remind->isNotEmpty())->count();
  @endphp
  <x-tenant.hero icon="history" :kicker="__('Gestion des adhérents')" tone="brand">
    <x-slot:title>{{ __('Renouvellements à venir') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Une adhésion se renouvelle en réglant les échéances suivantes. Cette page liste ce qui arrive dans la période choisie : échéances à régler, souscriptions qui se terminent, changements de catégorie d’âge et formules qui ne seront plus proposées.') }}</x-slot:subtitle>
    <x-slot:actions>
      <a href="{{ route('renewals.export', array_filter(['jours' => $days, 'q' => $search])) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a>
    </x-slot:actions>
  </x-tenant.hero>

  <div class="mt-4 flex flex-wrap items-center gap-2">
    <span class="text-sm text-ink/60">{{ __('Période :') }}</span>
    @foreach (\App\Services\Tenant\RenewalService::WINDOWS as $w)
      <a href="{{ route('renewals.index', array_filter(['jours' => $w, 'q' => $search])) }}" class="{{ $chip($w === $days) }}">{{ __(':n prochains jours', ['n' => $w]) }}</a>
    @endforeach
  </div>

  @if ($lateCount > 0)
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
      {{ trans_choice(':count échéance est déjà en retard : elle se traite dans les cotisations.|:count échéances sont déjà en retard : elles se traitent dans les cotisations.', $lateCount, ['count' => $lateCount]) }}
      @acces('contributions.index')<a href="{{ route('contributions.index', ['status' => 'overdue']) }}" class="font-semibold underline">{{ __('Voir les retards') }}</a>@endacces
    </div>
  @endif

  <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi :label="__('Adhérents à échéance')" :value="$dues->count()" icon="users" tone="brand" />
    <x-tenant.kpi :label="__('Reste à régler')" :value="$currency->format($dues->sum('remaining'))" icon="wallet" tone="leaf" />
    <x-tenant.kpi :label="__('Reliés à un compte MX-CONNECT')" :value="$linkedCount" icon="user-plus" tone="teal" />
    <x-tenant.kpi :label="__('Rappels possibles')" :value="$pending" icon="send" tone="amber" />
  </div>

  {{-- 1. Échéances à régler --}}
  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
    <h2 class="font-semibold text-navy">{{ __('Échéances à régler') }}</h2>
    <p class="mt-1 text-xs text-ink/55">
      @if ($grace > 0)
        {{ trans_choice('Délai de grâce de votre mutuelle : :count jour. Sans règlement, les droits sont suspendus le lendemain de ce délai.|Délai de grâce de votre mutuelle : :count jours. Sans règlement, les droits sont suspendus le lendemain de ce délai.', $grace, ['count' => $grace]) }}
      @else
        {{ __('Aucun délai de grâce : sans règlement, les droits sont suspendus dès le lendemain de l’échéance.') }}
      @endif
    </p>
      <form method="GET" action="{{ route('renewals.index') }}" class="mt-3 flex min-w-0 items-center gap-2">
        <input type="hidden" name="jours" value="{{ $days }}">
        <input name="q" value="{{ $search }}" maxlength="80" placeholder="{{ __('Nom, code ou téléphone') }}" class="min-w-0 flex-1 rounded-md border border-ink/15 bg-white px-3 py-2 text-sm" style="max-width:20rem">
        <button class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Rechercher') }}</button>
      </form>
    @if ($dues->isEmpty())
      <p class="mt-4 text-sm text-ink/55">{{ __('Aucune échéance à régler dans cette période.') }}</p>
    @else
      <form method="POST" action="{{ route('renewals.remind') }}">@csrf
        <input type="hidden" name="jours" value="{{ $days }}">
        <ul class="mt-4 divide-y divide-ink/5 text-sm">
          @foreach ($dues as $r)
            @php $can = $r->linked && $r->to_remind->isNotEmpty(); @endphp
            <li class="flex items-start gap-3 py-3">
              @if ($canRemind)
                <input type="checkbox" name="members[]" value="{{ $r->member->id }}" @checked($can) @disabled(! $can) class="mt-1" aria-label="{{ __('Choisir :name', ['name' => $r->member->last_name . ' ' . $r->member->first_name]) }}">
              @endif
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="min-w-0">
                    @acces('contributions.member')<a href="{{ route('contributions.member', $r->member) }}" class="font-semibold text-navy hover:underline">{{ $r->member->last_name }} {{ $r->member->first_name }}</a>@else<b class="text-navy">{{ $r->member->last_name }} {{ $r->member->first_name }}</b>@endacces
                    <span class="text-xs text-ink/55">{{ $r->member->member_code }}@if ($r->member->phone) · {{ $r->member->phone }}@endif</span>
                  </span>
                  <span class="font-semibold tabular-nums">{{ $currency->format($r->remaining) }}</span>
                </div>
                <div class="mt-1 text-xs text-ink/60">
                  {{ __('à régler le :date', ['date' => $r->first_due->format('d/m/Y')]) }}@if ($r->count > 1) · {{ trans_choice(':count échéance dans la période|:count échéances dans la période', $r->count, ['count' => $r->count]) }}@endif
                  · {{ __('droits suspendus à partir du :date sans règlement', ['date' => $r->suspended_from->format('d/m/Y')]) }}
                </div>
                <div class="mt-1 flex flex-wrap gap-1.5 text-[11px]">
                  @if ($r->late)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-800">{{ __('déjà en retard') }}</span>@endif
                  @unless ($r->linked)<span class="rounded-full bg-ink/5 px-2 py-0.5 text-ink/60">{{ __('sans compte MX-CONNECT : relancer par SMS ou appel') }}</span>@endunless
                  @if ($r->last_reminder)<span class="rounded-full bg-leaf-100 px-2 py-0.5 text-leaf-700">{{ __('rappel envoyé le :date', ['date' => $r->last_reminder->format('d/m/Y')]) }}</span>@endif
                </div>
              </div>
            </li>
          @endforeach
        </ul>
        @if ($canRemind)
          <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-ink/10 pt-4">
            @if ($pending > 0)
              <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Envoyer un rappel aux adhérents cochés') }}</button>
            @else
              <span class="text-sm font-medium text-ink/70">{{ __('Aucun rappel possible dans l’application : adhérents sans compte MX-CONNECT relié ou déjà rappelés.') }}</span>
            @endif
            <span class="text-xs text-ink/55">{{ __('Notification dans l’application MX-CONNECT (et e-mail si l’adhérent l’accepte). Une échéance n’est jamais rappelée deux fois. Aucune information médicale.') }}</span>
          </div>
        @endif
      </form>
    @endif
  </section>

  <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
    {{-- 2. Souscriptions qui se terminent --}}
    <section class="rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Souscriptions qui se terminent') }}</h2>
      @forelse ($endings as $e)
        <div class="mt-3 rounded-md bg-mist px-3 py-2 text-sm">
          <b>{{ $e->subscription->member?->last_name }} {{ $e->subscription->member?->first_name }}</b>
          <span class="text-xs text-ink/55">{{ $e->subscription->member?->member_code }}</span>
          <span class="block text-xs text-ink/60">{{ $e->subscription->guaranteeVersion?->guarantee?->name }} · {{ __('fin le :date', ['date' => $e->subscription->ends_on->format('d/m/Y')]) }}
            · @if ($e->replaced){{ __('remplacée par une nouvelle souscription') }}@else<span class="font-semibold text-amber-700">{{ __('aucune souscription ne lui succède') }}</span>@endif</span>
          @acces('subscriptions.show')<a href="{{ route('subscriptions.show', $e->subscription) }}" class="text-xs text-pine hover:underline">{{ __('Voir la souscription') }}</a>@endacces
        </div>
      @empty
        <p class="mt-3 text-sm text-ink/55">{{ __('Aucune souscription ne se termine dans cette période.') }}</p>
      @endforelse
    </section>

    {{-- 3. Changements de catégorie d'âge --}}
    <section class="rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Changements de catégorie d’âge') }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Seulement pour les formules à garanties : la prise en charge peut changer à 6 ans, à 18 ans et à l’âge senior fixé dans la formule.') }}</p>
      @forelse ($ages as $a)
        <div class="mt-3 rounded-md bg-mist px-3 py-2 text-sm">
          <b>{{ $a->name }}</b> <span class="text-xs text-ink/55">@if ($a->dependent){{ __('ayant droit de :name', ['name' => $a->member->last_name . ' ' . $a->member->first_name]) }}@else{{ __('adhérent') }}@endif · {{ $a->member->member_code }}</span>
          <span class="block text-xs text-ink/60">{{ __(':age ans le :date', ['age' => $a->age, 'date' => $a->on->format('d/m/Y')]) }} · {{ $categories[$a->from] ?? $a->from }} → {{ $categories[$a->to] ?? $a->to }}@if ($a->formula) · {{ $a->formula }}@endif</span>
        </div>
      @empty
        <p class="mt-3 text-sm text-ink/55">{{ __('Aucun changement de catégorie dans cette période.') }}</p>
      @endforelse
    </section>
  </div>

  {{-- 4. Formules en fin de commercialisation --}}
  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
    <h2 class="font-semibold text-navy">{{ __('Formules qui ne seront plus proposées') }}</h2>
    <p class="mt-1 text-xs text-ink/55">{{ __('Après la fin de commercialisation, plus aucune nouvelle souscription n’est possible ; les adhérents déjà couverts le restent. Pour les faire passer à une autre formule : Formules → Changements de formule.') }}</p>
    @forelse ($sales as $s)
      <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md bg-mist px-3 py-2 text-sm">
        <span><b>{{ $s->guarantee->name }}</b> <span class="block text-xs text-ink/60">{{ __('fin de commercialisation le :date', ['date' => \Illuminate\Support\Carbon::parse($s->guarantee->sale_to)->format('d/m/Y')]) }}</span></span>
        <span class="text-xs text-ink/70">{{ trans_choice(':count adhérent couvert|:count adhérents couverts', $s->subscribers, ['count' => $s->subscribers]) }}</span>
      </div>
    @empty
      <p class="mt-3 text-sm text-ink/55">{{ __('Aucune formule ne s’arrête dans cette période.') }}</p>
    @endforelse
  </section>
</x-layouts.tenant>
