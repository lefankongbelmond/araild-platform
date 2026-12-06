{{-- Missions de supervision de la fédération (lot F3, 2026-12-18) : missions en base centrale, filtrées sur la mutuelle. --}}
<x-layouts.tenant :title="__('Missions de la fédération')">
  @php $tones = ['open' => 'bg-leaf-50 text-leaf-700', 'closed' => 'bg-mist text-ink/70', 'cancelled' => 'bg-clay/10 text-clay']; @endphp
  <x-tenant.hero icon="shield" :kicker="__('Vie de la mutuelle')" tone="brand">
    <x-slot:title>{{ __('Missions de la fédération') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Missions de supervision ouvertes par votre fédération : échanges, documents et recommandations. Vous choisissez ce que vous transmettez ; la fédération n’a aucun accès à vos adhérents.') }}</x-slot:subtitle>
  </x-tenant.hero>
  <x-tenant.panel class="mt-6" :title="__('Missions')" icon="shield">
    @if (! $missions || $missions->isEmpty())
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune mission de supervision pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($missions as $m)
          <li class="py-3 text-sm">
            <a href="{{ route('supervision.show', $m->id) }}" class="flex flex-wrap items-start justify-between gap-2 hover:text-pine">
              <span class="min-w-0"><b>{{ $m->title }}</b>
                <span class="block text-xs text-ink/55">{{ $m->reference }} · {{ $m->organization?->name }} · {{ $m->themeLabel() }}</span></span>
              <span class="flex flex-wrap items-center gap-2 text-xs">
                @if ($m->mutual_unread)<span class="rounded-full bg-clay px-2 py-0.5 font-bold text-white">{{ trans_choice(':count nouveauté|:count nouveautés', $m->mutual_unread, ['count' => $m->mutual_unread]) }}</span>@endif
                @if ($m->pending_count)<span class="text-ink/55">{{ trans_choice(':count recommandation en attente|:count recommandations en attente', $m->pending_count, ['count' => $m->pending_count]) }}</span>@endif
                <span class="rounded-full px-2 py-0.5 {{ $tones[$m->status] ?? 'bg-mist' }}">{{ $m->statusLabel() }}</span>
              </span>
            </a>
          </li>
        @endforeach
      </ul>
      <div class="px-5 pb-4 sm:px-6">{{ $missions->links() }}</div>
    @endif
  </x-tenant.panel>
</x-layouts.tenant>
