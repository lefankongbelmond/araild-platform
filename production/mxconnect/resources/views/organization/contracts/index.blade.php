@php $tones = ['active' => 'bg-leaf-50 text-leaf-700', 'suspended' => 'bg-amber-50 text-amber-700', 'ended' => 'bg-mist text-ink/60']; @endphp
<x-layouts.organization title="{{ __('Contrats et salariés') }}">
  <x-tenant.hero icon="users" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Contrats et salariés') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Vos contrats collectifs auprès de vos mutuelles partenaires : salariés couverts, statut de couverture, parts de cotisation, demandes d’ajout et de retrait, appels de cotisation groupés.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($data['errors'])<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('Données momentanément indisponibles pour : :list.', ['list' => implode(', ', $data['errors'])]) }}</div>@endif
  <x-tenant.panel class="mt-6" :title="__('Contrats (:count)', ['count' => count($data['rows'])])" icon="library">
    @if (empty($data['rows']))
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun contrat collectif pour l’instant. Il est enregistré par la mutuelle partenaire, une fois le partenariat accepté.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($data['rows'] as $c)
          <li class="py-3 text-sm">
            <a href="{{ route('org.contracts.show', [$c['mutual_id'], $c['id']]) }}" class="flex flex-wrap items-start justify-between gap-2 hover:text-pine">
              <span class="min-w-0"><b>{{ $c['mutual'] }}</b>
                <span class="block text-xs text-ink/55">{{ $c['reference'] }} · {{ $c['formula'] }} · {{ __('part patronale :p %', ['p' => $c['pct']]) }} · {{ __('depuis le :date', ['date' => $c['starts_on']]) }}</span></span>
              <span class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-ink/55">{{ trans_choice(':count salarié|:count salariés', $c['workers'], ['count' => $c['workers']]) }}</span>
                @if ($c['pending'])<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ trans_choice(':count demande en attente|:count demandes en attente', $c['pending'], ['count' => $c['pending']]) }}</span>@endif
                <span class="rounded-full px-2 py-0.5 {{ $tones[$c['status']] ?? 'bg-mist' }}">{{ $c['status_label'] }}</span>
              </span>
            </a>
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
</x-layouts.organization>
