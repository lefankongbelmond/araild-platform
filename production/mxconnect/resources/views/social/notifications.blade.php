<x-layouts.social title="{{ __('Notifications') }}" active="notifications">
  <div class="mx-row mx-between"><h1 style="font-size:22px">{{ __('Notifications') }}</h1>
    <form method="POST" action="{{ route('social.notifications.read') }}">@csrf<button class="mx-btn mx-btn--ghost mx-btn--sm">{{ __('Tout marquer comme lu') }}</button></form></div>
  {{-- Lot N1 : proposition d'activer les notifications sur l'appareil (affichée par le script seulement si possible). --}}
  <div data-push hidden><div data-push-msg hidden role="status"></div></div>
  <div data-push-cta hidden style="margin-bottom:12px">
    <div class="mx-card mx-card__pad mx-row mx-row--wrap mx-between">
      <span class="mx-small">{{ __('Recevez vos notifications sur cet appareil, même quand MX-CONNECT est fermé.') }}</span>
      <span class="mx-row" style="gap:6px"><button type="button" class="mx-btn mx-btn--primary mx-btn--sm" data-push-enable data-error="{{ __('Activation impossible sur cet appareil.') }}">{{ __('Activer') }}</button>
        <a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('social.settings') }}#appareils">{{ __('Réglages') }}</a></span>
    </div>
  </div>
  <section class="mx-card">
    @forelse ($items as $n)
      @php $icon = ['comment' => 'comment', 'reply' => 'comment', 'message' => 'message', 'adhesion' => 'file', 'mutuelle' => 'building', 'mention' => 'at', 'follow' => 'users', 'demande' => 'handshake', 'resultat' => 'target', 'evenement' => 'calendar', 'moderation' => 'shield'][$n->type] ?? 'bell'; @endphp
      <a class="mx-notif @if(! $n->read_at) is-unread @endif" href="{{ route('social.notifications.open', $n->id) }}">
        <span class="mx-avatar mx-avatar--sm" style="background:var(--mx-blue-soft);color:var(--mx-blue)"><x-mx.icon :name="$icon" :size="16"/></span>
        <span class="mx-grow"><b class="mx-small">{{ $n->title }}</b>@if($n->body)<span class="mx-xs mx-muted" style="display:block">{{ $n->body }}</span>@endif</span>
        <span class="mx-xs mx-muted">{{ $n->created_at->diffForHumans() }}</span>
      </a>
    @empty
      <p class="mx-card__pad mx-small mx-muted">{{ __('Aucune notification.') }}</p>
    @endforelse
  </section>
  {{ $items->links('social.partials.pagination') }}
</x-layouts.social>
