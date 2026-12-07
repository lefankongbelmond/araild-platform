{{-- Inscrits d'un événement de la mutuelle (lot C1, 2026-12-23) : nom et dates seulement. --}}
<x-layouts.tenant :title="__('Inscrits')">
  @php $s = $post->eventSetting; @endphp
  <p><a href="{{ route('social-presence.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Réseau social') }}</a></p>
  <x-tenant.hero icon="users" :kicker="__('Événement')" tone="brand">
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:subtitle>{{ $post->event_starts_at?->format('d/m/Y H:i') }}@if ($post->event_location) · {{ $post->event_location }}@endif @if ($s) · {{ $s->formatLabel() }}@endif</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('social-presence.attendees', ['post' => $post->id, 'format' => 'csv']) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a>
      <a href="{{ route('social-presence.edit', $post->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Modifier') }}</a></x-slot:actions>
  </x-tenant.hero>

  <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <x-tenant.kpi :label="__('Inscrits')" :value="$taken" icon="users" tone="brand" :hint="$s?->capacity ? __('sur :n places', ['n' => $s->capacity]) : __('Sans limite de places')"/>
    <x-tenant.kpi :label="__('Inscriptions')" :value="$s?->registration_open ? __('Ouvertes') : __('Fermées')" icon="check" tone="leaf" :hint="$s?->registration_closes_at ? __('jusqu’au :date', ['date' => $s->registration_closes_at->format('d/m/Y H:i')]) : null"/>
  </div>

  <x-tenant.panel class="mt-6" :title="__('Liste (:count)', ['count' => $list->count()])" icon="users">
    @if ($list->isEmpty())
      <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucun inscrit pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($list as $r)
          <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
            <span class="min-w-0">{{ $r->account?->name ?: '—' }}</span>
            <span class="text-xs {{ $r->status === 'registered' ? 'text-leaf-700' : 'text-ink/50' }}">{{ $r->status === 'registered' ? __('Inscrit(e) le :date', ['date' => $r->registered_at?->format('d/m/Y H:i')]) : __('Désinscrit(e) le :date', ['date' => $r->cancelled_at?->format('d/m/Y H:i')]) }}</span>
          </li>
        @endforeach
      </ul>
    @endif
    <p class="border-t border-ink/5 px-5 py-3 text-xs text-ink/50 sm:px-6">{{ __('Seuls le nom et les dates d’inscription sont visibles. Les inscrits reçoivent un rappel la veille de l’événement.') }}</p>
  </x-tenant.panel>
</x-layouts.tenant>
