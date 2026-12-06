{{-- Ruptures de stock déclarées par les établissements conventionnés (lot P5, 2026-12-14). --}}
<x-layouts.tenant :title="__('Ruptures de stock')">
  <x-tenant.hero icon="alert" :kicker="__('Gestion des adhérents')" tone="amber">
    <x-slot:title>{{ __('Ruptures de stock') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Médicaments de votre liste que des pharmacies et établissements conventionnés ont déclarés en rupture, pour orienter les adhérents et préparer les substitutions.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('stock.index') }}" class="rounded-md px-3 py-1.5 {{ $tab === 'open' ? 'bg-navy text-white' : 'border border-ink/10 bg-white text-ink/70' }}">{{ __('En cours (:count)', ['count' => $groups->sum(fn ($g) => $g->rows->count())]) }}</a>
    <a href="{{ route('stock.index', ['vue' => 'historique']) }}" class="rounded-md px-3 py-1.5 {{ $tab === 'history' ? 'bg-navy text-white' : 'border border-ink/10 bg-white text-ink/70' }}">{{ __('Terminées (:count)', ['count' => $resolvedCount]) }}</a>
  </div>

  @if ($tab === 'open')
    <p class="mt-4 text-xs text-ink/55">@if ($pharmacies > 0){{ trans_choice(':count pharmacie conventionnée active dans votre réseau.|:count pharmacies conventionnées actives dans votre réseau.', $pharmacies, ['count' => $pharmacies]) }}@else{{ __('Aucune pharmacie conventionnée active (type « Pharmacie » du registre) dans votre réseau.') }}@endif</p>
    @forelse ($groups as $g)
      <section class="mt-4 rounded-lg border border-ink/10 bg-white p-5 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="min-w-0"><b class="text-navy">{{ $g->medicine?->label }}</b>@if ($g->medicine?->presentation) <span class="text-xs text-ink/55">{{ $g->medicine->presentation }}</span>@endif</span>
          <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ trans_choice('en rupture dans :count établissement|en rupture dans :count établissements', $g->count, ['count' => $g->count]) }}@if ($pharmacies > 0) {{ trans_choice('(sur :count pharmacie)|(sur :count pharmacies)', $pharmacies, ['count' => $pharmacies]) }}@endif</span>
        </div>
        <ul class="mt-3 space-y-1">
          @foreach ($g->rows as $o)
            <li class="text-xs text-ink/70">{{ $names[$o->care_provider_id] ?? '—' }} · {{ __('depuis le :date', ['date' => $o->started_on->format('d/m/Y')]) }}@if ($o->expected_on) · {{ __('retour prévu le :date', ['date' => $o->expected_on->format('d/m/Y')]) }}@endif @if ($o->isLate())<span class="font-semibold text-amber-700">· {{ __('retour prévu dépassé') }}</span>@endif @if ($o->note)· {{ $o->note }}@endif</li>
          @endforeach
        </ul>
      </section>
    @empty
      <p class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm text-ink/55">{{ __('Aucune rupture de stock déclarée en ce moment.') }}</p>
    @endforelse
  @else
    <ul class="mt-4 divide-y divide-ink/5 rounded-lg border border-ink/10 bg-white text-sm">
      @forelse ($history as $o)
        <li class="px-4 py-3"><b>{{ $o->medicine?->label }}</b> <span class="text-xs text-ink/60">· {{ $names[$o->care_provider_id] ?? '—' }} · {{ __('du :from au :to', ['from' => $o->started_on->format('d/m/Y'), 'to' => $o->ended_on?->format('d/m/Y')]) }} · {{ trans_choice(':count jour|:count jours', $o->days(), ['count' => $o->days()]) }}</span></li>
      @empty
        <li class="px-4 py-10 text-center text-ink/45">{{ __('Aucune rupture terminée.') }}</li>
      @endforelse
    </ul>
    <div class="mt-4">{{ $history->links() }}</div>
  @endif
</x-layouts.tenant>
