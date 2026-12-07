{{-- Campagnes visibles par le partenaire (lot PA4) : objectif, progression, bonus. --}}
<x-layouts.organization title="{{ __('Campagnes') }}">
  <x-tenant.hero icon="zap" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Campagnes') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Un bonus récompense les nouvelles mutuelles clientes rattachées pendant la campagne et ayant payé une facture d’abonnement pendant cette même période.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @forelse ($campaigns as $c)
    @php $n = (int) ($progress[$c->id] ?? 0); $pct = min(100, (int) round($n * 100 / max(1, $c->target_clients))); @endphp
    <x-tenant.panel class="mt-6 p-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ $c->name }}</h2>
        <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerCampaign::STATUSES[$c->status] ?? $c->status) }}</span>
      </div>
      <p class="mt-1 text-sm text-ink/60">{{ __('du :from au :to', ['from' => $c->starts_on->format('d/m/Y'), 'to' => $c->ends_on->format('d/m/Y')]) }} · {{ __('bonus : :amount', ['amount' => $c->currency?->format($c->bonus_minor)]) }}</p>
      @if ($c->description)<p class="mt-2 text-sm text-ink/80" style="white-space:pre-line">{{ $c->description }}</p>@endif
      <div class="mt-4 text-sm"><b>{{ $n }}</b> / {{ $c->target_clients }} {{ __('nouvelle(s) mutuelle(s) payante(s)') }}</div>
      <div class="mt-2 h-2 overflow-hidden rounded-full bg-mist" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Progression') }}"><div class="h-2 rounded-full bg-pine" style="width:{{ $pct }}%"></div></div>
      @if (isset($bonuses[$c->id]))<p class="mt-3 text-sm text-leaf-700">{{ __('Bonus obtenu : :status.', ['status' => __(\App\Models\Partner\PartnerCommission::STATUSES[$bonuses[$c->id]] ?? $bonuses[$c->id])]) }}</p>@endif
    </x-tenant.panel>
  @empty
    <x-tenant.panel class="mt-6 p-6 text-sm text-ink/70">{{ __('Aucune campagne en cours.') }}</x-tenant.panel>
  @endforelse
</x-layouts.organization>
