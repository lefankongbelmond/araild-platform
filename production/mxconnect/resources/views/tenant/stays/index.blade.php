{{-- Hospitalisations : séjours ouverts par les établissements (lot P4, 2026-12-13). Donnée de santé. --}}
<x-layouts.tenant :title="__('Hospitalisations')">
  @php $tabs = ['open' => __('En cours'), 'discharged' => __('Sortie enregistrée'), 'cancelled' => __('Annulés'), 'all' => __('Tous')]; @endphp
  <x-tenant.hero icon="stethoscope" :kicker="__('Gestion des adhérents')" tone="brand">
    <x-slot:title>{{ __('Hospitalisations') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Séjours ouverts par les établissements conventionnés : entrée, sortie, soins rattachés et plafond « par séjour ». Aucun diagnostic n’est enregistré.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach ($tabs as $k => $l)
      <a href="{{ route('stays.index', array_filter(['statut' => $k, 'q' => $search])) }}" class="rounded-md px-3 py-1.5 {{ $status === $k ? 'bg-navy text-white' : 'border border-ink/10 bg-white text-ink/70' }}">{{ $l }}@if ($k !== 'all') ({{ $counts[$k] ?? 0 }})@endif</a>
    @endforeach
    <form method="GET" action="{{ route('stays.index') }}" class="flex w-full min-w-0 items-center gap-2">
      <input type="hidden" name="statut" value="{{ $status }}">
      <input name="q" value="{{ $search }}" maxlength="80" placeholder="{{ __('Référence, nom ou code adhérent') }}" class="min-w-0 flex-1 rounded-md border border-ink/15 bg-white px-3 py-2 text-sm" style="max-width:20rem">
      <button class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Rechercher') }}</button>
    </form>
  </div>

  <ul class="mt-4 divide-y divide-ink/5 rounded-lg border border-ink/10 bg-white text-sm">
    @forelse ($stays as $s)
      <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
        <span class="min-w-0"><a href="{{ route('stays.show', $s->id) }}" class="font-semibold text-navy hover:underline">{{ $s->personName() }}</a>
          <span class="text-xs text-ink/55">{{ $s->member?->member_code }}</span>
          <span class="block text-xs text-ink/60">{{ $s->label() }} · {{ $providers[$s->care_provider_id] ?? '—' }} · {{ $s->kindLabel() }} · {{ __('entrée le :date', ['date' => $s->admitted_on->format('d/m/Y')]) }}@if ($s->discharged_on) · {{ __('sortie le :date', ['date' => $s->discharged_on->format('d/m/Y')]) }}@endif · {{ trans_choice(':count journée|:count journées', $s->days(), ['count' => $s->days()]) }}</span></span>
        <span class="text-right text-xs"><span class="{{ $s->status === 'open' ? 'text-pine' : 'text-ink/55' }}">{{ $s->statusLabel() }}@if ($s->emergency) · {{ __('urgence') }}@endif</span>
          <span class="block tabular-nums text-ink/70">{{ trans_choice(':count soin|:count soins', (int) $s->care_count, ['count' => (int) $s->care_count]) }} · {{ $currency->format((int) $s->mutual_sum) }}</span></span>
      </li>
    @empty
      <li class="px-4 py-10 text-center text-ink/45">{{ __('Aucun séjour.') }}</li>
    @endforelse
  </ul>
  <div class="mt-4">{{ $stays->links() }}</div>
</x-layouts.tenant>
