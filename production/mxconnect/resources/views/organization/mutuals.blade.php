<x-layouts.organization title="{{ __('Mutuelles affiliées') }}">
  <x-tenant.hero icon="library" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Mutuelles affiliées') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Affiliations acceptées par chaque mutuelle, et demandes en attente de leur accord. Aucune donnée d’adhérent n’est partagée avec la fédération.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <x-tenant.panel class="mt-6" :title="__('Mutuelles (:count)', ['count' => $links->count()])" icon="library">
    @if ($links->isEmpty())
      <p class="px-5 pb-5 text-sm text-ink/60 sm:px-6">{{ __('Aucune mutuelle affiliée pour l’instant. Les demandes d’affiliation sont faites par l’équipe MX-CONNECT puis acceptées par chaque mutuelle.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($links as $l)
          @php $mut = $l->mutual; $place = collect([$mut?->city, $mut?->region, $mut?->country?->name])->filter()->implode(', '); @endphp
          <li class="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
            <div class="min-w-0"><b>{{ $mut?->name ?? '—' }}</b>
              <div class="text-xs text-ink/55">{{ $place ?: __('Localisation non renseignée') }}@if($mut?->status === 'suspended') · <span class="text-clay">{{ __('Mutuelle suspendue sur la plateforme') }}</span>@endif</div></div>
            <div class="text-right text-xs">
              <span class="rounded-full px-2 py-0.5 {{ $l->status === 'active' ? 'bg-leaf-50 text-leaf-700' : 'bg-amber-50 text-amber-700' }}">{{ $l->statusLabel() }}</span>
              @if ($l->status === 'active' && $l->decided_at)<div class="mt-1 text-ink/45">{{ __('depuis le :date', ['date' => $l->decided_at->format('d/m/Y')]) }}</div>@endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
</x-layouts.organization>
