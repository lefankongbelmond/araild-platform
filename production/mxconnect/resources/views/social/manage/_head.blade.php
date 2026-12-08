{{-- En-tête de l'espace de gestion d'une page : $page, $tab, $canInbox, $openRequests --}}
<section class="mx-card mx-card__pad mx-stack" style="gap:10px">
  <div class="mx-row" style="gap:12px;min-width:0">
    <x-mx.avatar :src="$page->profile?->logoUrl()" :name="$page->name" org />
    <div style="min-width:0"><p class="mx-xs mx-muted">{{ __('Gérer la page') }}</p>
      <a href="{{ route('social.mutual', $page->slug) }}" style="color:inherit"><b class="mx-truncate" style="display:block;font-size:17px">{{ $page->name }}</b></a></div>
  </div>
  <nav class="mx-segment" aria-label="{{ __('Gestion de la page') }}">
    <a href="{{ route('social.manage.projects', $page->slug) }}" @class(['is-active' => $tab === 'projets'])>{{ __('Projets') }}</a>
    <a href="{{ route('social.manage.opportunities', $page->slug) }}" @class(['is-active' => $tab === 'opportunites'])>{{ __('Opportunités') }}</a>
    @if ($page->profile?->owner_account_id && \Illuminate\Support\Facades\Route::has('social.manage.planning') && \App\Services\Social\EditorialService::accountsReady())
      @php $waiting = \App\Models\Social\ScheduledPost::where('mutual_id', $page->id)->where('status', 'proposed')->count(); @endphp
      <a href="{{ route('social.manage.planning', $page->slug) }}" @class(['is-active' => $tab === 'planning'])>{{ __('Planning') }} @if($waiting)({{ $waiting }})@endif</a>
    @endif
    @if ($canInbox)
      <a href="{{ route('social.manage.requests', $page->slug) }}" @class(['is-active' => $tab === 'demandes'])>{{ __('Demandes reçues') }} @if($openRequests)({{ $openRequests }})@endif</a>
    @endif
  </nav>
</section>
