{{-- Campagnes partenaires (lot PA4) : bonus si l'objectif de nouvelles mutuelles clientes PAYANTES est atteint. --}}
@php $field = 'mt-1 h-9 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm'; @endphp
<x-layouts.network title="{{ __('Campagnes partenaires') }}">
  <h1 class="text-2xl font-semibold tracking-tight">{{ __('Campagnes partenaires') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Un bonus récompense les ventes payées : nouvelles mutuelles clientes rattachées pendant la période et ayant payé une facture d’abonnement pendant cette même période. Jamais le recrutement de partenaires. À la clôture (après la date de fin), chaque bonus mérité est créé « à valider » dans les commissions.') }}</p>

  @if ($canEdit)
    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Nouvelle campagne') }}</h2>
      <form method="POST" action="{{ route('network.partners.campaigns.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">@csrf
        <label class="block text-xs font-medium text-ink/70 sm:col-span-2">{{ __('Nom') }}<input name="name" required maxlength="160" class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70 sm:col-span-2">{{ __('Partenaires concernés') }}<select name="organization_id" class="{{ $field }}"><option value="">{{ __('Tous les partenaires') }}</option>@foreach ($partners as $pt)<option value="{{ $pt->id }}">{{ $pt->name }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Début') }}<input type="date" name="starts_on" required class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Fin') }}<input type="date" name="ends_on" required class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Objectif (nouvelles mutuelles payantes)') }}<input type="number" name="target_clients" required min="1" max="1000" class="{{ $field }}"></label>
        <div class="grid grid-cols-2 gap-2">
          <label class="block text-xs font-medium text-ink/70">{{ __('Bonus') }}<input name="bonus" required inputmode="decimal" class="{{ $field }}"></label>
          <label class="block text-xs font-medium text-ink/70">{{ __('Devise') }}<select name="currency_id" class="{{ $field }}">@foreach ($currencies as $cu)<option value="{{ $cu->id }}" @selected($cu->code === 'XAF')>{{ $cu->code }}</option>@endforeach</select></label>
        </div>
        <label class="block text-xs font-medium text-ink/70 sm:col-span-2">{{ __('Description (visible par les partenaires)') }}<textarea name="description" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border border-ink/10 bg-white px-3 py-2 text-sm"></textarea></label>
        <div><button class="h-9 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Créer la campagne') }}</button></div>
      </form>
    </section>
  @endif

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    @forelse ($campaigns as $c)
      <div class="border-t border-ink/5 px-5 py-4 text-sm first:border-t-0 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="min-w-0"><b>{{ $c->name }}</b> <span class="ml-2 rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerCampaign::STATUSES[$c->status] ?? $c->status) }}</span>
            <div class="text-xs text-ink/55">{{ __('du :from au :to', ['from' => $c->starts_on->format('d/m/Y'), 'to' => $c->ends_on->format('d/m/Y')]) }} · {{ __('objectif : :n nouvelle(s) mutuelle(s) payante(s)', ['n' => $c->target_clients]) }} · {{ __('bonus : :amount', ['amount' => $c->currency?->format($c->bonus_minor)]) }} · {{ $c->organization?->name ?? __('Tous les partenaires') }}</div></div>
          @if ($c->status === 'active' && $canEdit)
            <div class="flex flex-wrap gap-2">
              <form method="POST" action="{{ route('network.partners.campaigns.close', $c->id) }}">@csrf<button class="h-9 rounded-xl bg-navy px-3 text-sm font-semibold text-white" @disabled($c->ends_on->gte(today()))>{{ __('Clôturer') }}</button></form>
              <form method="POST" action="{{ route('network.partners.campaigns.cancel', $c->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Annuler cette campagne ? Aucun bonus ne sera créé.')) }})">@csrf<button class="h-9 rounded-xl border border-clay/40 px-3 text-sm text-clay">{{ __('Annuler') }}</button></form>
            </div>
          @endif
        </div>
        @if (! empty($progress[$c->id]))
          <ul class="mt-2 grid gap-1 text-xs text-ink/70 sm:grid-cols-2">
            @foreach ($progress[$c->id] as $row)<li>{{ $row['org']->name }} : <b>{{ $row['n'] }}</b> / {{ $c->target_clients }}</li>@endforeach
          </ul>
        @endif
      </div>
    @empty
      <p class="px-5 py-8 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune campagne.') }}</p>
    @endforelse
  </section>
</x-layouts.network>
