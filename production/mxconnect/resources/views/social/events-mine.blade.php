{{-- Mes inscriptions aux événements (lot C1, 2026-12-23). --}}
<x-layouts.social title="{{ __('Mes inscriptions') }}" active="evenements">
  <div class="mx-row mx-between mx-row--wrap">
    <h1 style="font-size:22px">{{ __('Mes inscriptions') }}</h1>
    <nav class="mx-segment" style="width:auto" aria-label="{{ __('Période') }}">
      <a href="{{ route('social.events') }}">{{ __('À venir') }}</a>
      <a href="{{ route('social.events', ['periode' => 'passes']) }}">{{ __('Passés') }}</a>
      <a href="{{ route('social.events.mine') }}" class="is-active">{{ __('Mes inscriptions') }}</a>
    </nav>
  </div>
  @if ($posts->isEmpty())
    @include('social.partials.empty', ['icon' => 'calendar', 'title' => __('Aucune inscription à venir'), 'text' => __('Inscrivez-vous aux événements des mutuelles depuis leur publication : vous recevrez une confirmation et un rappel la veille.')])
  @else
    <div class="mx-stack">
      @foreach ($posts as $post)
        <article class="mx-card mx-card__pad">
          <div class="mx-row" style="gap:12px;align-items:flex-start">
            <div class="mx-cal" style="width:52px;text-align:center;background:var(--mx-blue-soft);border-radius:10px;padding:6px 0;line-height:1.1;flex-shrink:0"><b>{{ $post->event_starts_at->format('d') }}</b><br><span class="mx-small">{{ $post->event_starts_at->translatedFormat('M Y') }}</span></div>
            <div style="min-width:0">
              <a href="{{ route('social.post', $post->id) }}" style="font-weight:650;color:var(--mx-heading)">{{ app(\App\Services\Social\EventService::class)->title($post) }}</a>
              <p class="mx-small mx-muted" style="margin:2px 0 0">{{ $post->authorName() }} · {{ $post->event_starts_at->translatedFormat('l j F Y \à H\hi') }}@if ($post->event_location) · {{ $post->event_location }}@endif @if ($post->eventSetting) · {{ $post->eventSetting->formatLabel() }}@endif</p>
              @if ($post->eventSetting?->online_url)<p class="mx-small" style="margin:4px 0 0">{{ __('Lien de connexion :') }} <a href="{{ $post->eventSetting->online_url }}" target="_blank" rel="noopener nofollow">{{ \Illuminate\Support\Str::limit($post->eventSetting->online_url, 60) }}</a></p>@endif
              <div class="mx-row" style="flex-wrap:wrap;gap:8px;margin-top:8px">
                <a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('social.events.ics', $post->id) }}"><x-mx.icon name="download" :size="14"/> {{ __('Ajouter à mon agenda') }}</a>
                @if (! $post->event_starts_at->isPast())<form method="POST" action="{{ route('social.events.cancel', $post->id) }}">@csrf<button class="mx-btn mx-btn--ghost mx-btn--sm">{{ __('Me désinscrire') }}</button></form>@endif
              </div>
            </div>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</x-layouts.social>
