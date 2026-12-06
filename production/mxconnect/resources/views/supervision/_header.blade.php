{{-- Mission de supervision (lot F3) : en-tête commun aux deux côtés. $mission, $side (federation|mutual). --}}
@php
  $tone = ['open' => 'bg-leaf-50 text-leaf-700', 'closed' => 'bg-mist text-ink/70', 'cancelled' => 'bg-clay/10 text-clay'][$mission->status] ?? 'bg-mist text-ink/70';
  $other = $side === 'federation' ? ($mission->mutual?->name ?? '—') : ($mission->organization?->name ?? '—');
@endphp
<x-tenant.panel class="mt-6 p-5 sm:p-6">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <span class="text-xs font-semibold uppercase tracking-wider text-ink/50">{{ $mission->reference }} · {{ $mission->themeLabel() }}</span>
    <span class="rounded-full px-2 py-0.5 text-xs {{ $tone }}">{{ $mission->statusLabel() }}</span>
  </div>
  <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
    <div><dt class="text-xs text-ink/50">{{ $side === 'federation' ? __('Mutuelle') : __('Fédération') }}</dt><dd class="font-semibold">{{ $other }}</dd></div>
    <div><dt class="text-xs text-ink/50">{{ __('Période prévue') }}</dt><dd>@if ($mission->planned_from){{ $mission->planned_from->format('d/m/Y') }}@if ($mission->planned_to) – {{ $mission->planned_to->format('d/m/Y') }}@endif @else{{ __('Non précisée') }}@endif</dd></div>
    <div><dt class="text-xs text-ink/50">{{ __('Ouverte le') }}</dt><dd>{{ $mission->created_at->format('d/m/Y') }}@if ($mission->opened_by_name) · {{ $mission->opened_by_name }}@endif</dd></div>
  </dl>
  <h3 class="mt-4 text-sm font-semibold text-[#0B1F3A]">{{ __('Objet de la mission') }}</h3>
  <p class="mt-1 whitespace-pre-line text-sm text-ink/70">{{ $mission->objective }}</p>
  @if ($mission->status === 'closed' && $mission->report)
    <div class="mt-4 rounded-xl border border-leaf-100 bg-leaf-50 p-4">
      <h3 class="text-sm font-semibold text-leaf-700">{{ __('Conclusions (clôture du :date)', ['date' => $mission->closed_at?->format('d/m/Y')]) }}</h3>
      <p class="mt-1 whitespace-pre-line text-sm text-ink/80">{{ $mission->report }}</p>
    </div>
  @elseif ($mission->status === 'cancelled')
    <div class="mt-4 rounded-xl border border-clay/30 bg-clay/5 p-4 text-sm"><b class="text-clay">{{ __('Mission annulée le :date', ['date' => $mission->closed_at?->format('d/m/Y')]) }}</b> — {{ $mission->cancel_note }}</div>
  @endif
</x-tenant.panel>
