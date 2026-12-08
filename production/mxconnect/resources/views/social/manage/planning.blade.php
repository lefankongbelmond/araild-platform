{{-- Lot N4 (2027-01-07) : planning éditorial d'une page créée par un membre (même service que le lot N3). --}}
@php
  $SP = \App\Models\Social\ScheduledPost::class;
  $E = \App\Services\Social\EditorialService::class;
  $dt = fn ($d) => $d->translatedFormat('d M Y · H:i');
  $e = $edit;
  $ack = __('Je confirme : aucune donnée médicale ni information sur la santé d’une personne.');
  $box = 'white-space:pre-line;overflow-wrap:anywhere;background:var(--mx-bg,#f5f7fb);border-radius:10px;padding:10px 12px;margin:6px 0 0';
@endphp
<x-layouts.social :title="__('Planning éditorial · :name', ['name' => $page->name])" active="pages">
  @include('social.manage._head')

  <section class="mx-card mx-card__pad mx-stack" style="gap:8px">
    <h1 style="font-size:20px">{{ __('Planning éditorial') }}</h1>
    <p class="mx-small mx-muted">{{ __('Programmez les publications de la page à l’avance. Un assistant (Claude, ChatGPT…) peut aussi en proposer avec un jeton : elles attendent la validation d’un gestionnaire avant d’être publiées.') }}</p>
    @if ($dailyLimit > 0)<p class="mx-xs mx-muted">{{ __('Au plus :n publications programmées par jour pour une page.', ['n' => $dailyLimit]) }}</p>@endif
    @if ($errors->any())<div class="mx-alert mx-alert--err" role="alert">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
  </section>

  <section class="mx-card mx-card__pad">
    @include('partials.editorial-calendar')
  </section>

  @if ($newToken)
    <section class="mx-card mx-card__pad mx-stack" style="gap:8px;border:1px solid var(--mx-blue,#2E9E4F)">
      <b>{{ __('Votre jeton (affiché une seule fois) :') }}</b>
      <p class="mx-small" dir="ltr" style="font-family:monospace;overflow-wrap:anywhere;{{ $box }}">{{ $newToken }}</p>
      <b class="mx-small">{{ __('ChatGPT (GPT personnalisé → Actions)') }}</b>
      <p class="mx-small mx-muted" style="overflow-wrap:anywhere">{{ __('Importer le schéma depuis :url ; authentification « Clé API », type « Bearer », coller le jeton.', ['url' => $base . '/openapi.json']) }}</p>
      <b class="mx-small">{{ __('Claude (connecteur MCP)') }}</b>
      <p class="mx-small mx-muted" style="overflow-wrap:anywhere">{{ __('Claude Desktop ou Claude Code : adresse :url avec l’en-tête « Authorization: Bearer » + le jeton.', ['url' => $base . '/mcp']) }}</p>
      <p class="mx-small mx-muted">{{ __('claude.ai (connecteur personnalisé, sans en-tête) : adresse ci-dessous. Elle contient le jeton : ne la partagez pas.') }}</p>
      <p class="mx-xs" dir="ltr" style="font-family:monospace;overflow-wrap:anywhere;{{ $box }}">{{ $base }}/mcp/{{ $newToken }}</p>
    </section>
  @endif

  <section class="mx-card mx-card__pad mx-stack" style="gap:10px">
    <h2 style="font-size:17px">{{ __('À valider (:count)', ['count' => $proposed->count()]) }}</h2>
    @forelse ($proposed as $x)
      <div class="mx-stack" style="gap:6px;border-top:1px solid rgba(15,46,43,.08);padding-top:10px">
        <p class="mx-xs mx-muted">{{ $dt($x->publish_at) }} · {{ __($SP::SOURCES[$x->source]) }}@if ($x->token) · {{ $x->token->name }}@endif @if ($x->ai_assisted) · {{ __('Rédigé avec l’aide de l’IA') }}@endif</p>
        <p class="mx-small" style="{{ $box }}">{{ $x->body }}</p>
        @if ($x->relationLoaded('media') && $x->media->isNotEmpty())<div class="mx-row mx-row--wrap" style="gap:6px">@foreach ($x->media as $m)<img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="72" height="72" loading="lazy" style="width:72px;height:72px;object-fit:cover;border-radius:8px">@endforeach</div>@endif
        <form method="POST" action="{{ route('social.manage.planning.approve', [$page->slug, $x->id]) }}" class="mx-stack" style="gap:6px">@csrf
          <label class="mx-check mx-small"><input type="checkbox" name="medical_ack" value="1" required> <span>{{ $ack }}</span></label>
          <div class="mx-row mx-row--wrap" style="gap:6px"><button class="mx-btn mx-btn--primary mx-btn--sm">{{ __('Valider') }}</button>
            <a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('social.manage.planning', [$page->slug, 'modifier' => $x->id]) }}#edition">{{ __('Corriger') }}</a></div>
        </form>
        <form method="POST" action="{{ route('social.manage.planning.reject', [$page->slug, $x->id]) }}" class="mx-row mx-row--wrap" style="gap:6px">@csrf
          <label class="mx-sr" for="note-{{ $x->id }}">{{ __('Motif du refus') }}</label>
          <input class="mx-input" id="note-{{ $x->id }}" name="note" required minlength="5" maxlength="500" placeholder="{{ __('Motif du refus') }}" style="flex:1;min-width:0;height:36px">
          <button class="mx-btn mx-btn--ghost mx-btn--sm">{{ __('Refuser') }}</button>
        </form>
      </div>
    @empty
      <p class="mx-small mx-muted">{{ __('Aucune proposition en attente.') }}</p>
    @endforelse
  </section>

  <section class="mx-card mx-card__pad mx-stack" style="gap:10px">
    <h2 style="font-size:17px">{{ __('Programmées (:count)', ['count' => $upcoming->count()]) }}</h2>
    @forelse ($upcoming as $x)
      <div class="mx-stack" style="gap:6px;border-top:1px solid rgba(15,46,43,.08);padding-top:10px">
        <p class="mx-xs mx-muted">{{ $dt($x->publish_at) }} · {{ __($SP::STATUSES[$x->status]) }}@if ($x->ai_assisted) · {{ __('Rédigé avec l’aide de l’IA') }}@endif @if ($x->decided_by_name) · {{ __('validée par :name', ['name' => $x->decided_by_name]) }}@endif</p>
        <p class="mx-small" style="white-space:pre-line;overflow-wrap:anywhere">{{ \Illuminate\Support\Str::limit($x->body, 400) }}</p>
        @if ($x->relationLoaded('media') && $x->media->isNotEmpty())<div class="mx-row mx-row--wrap" style="gap:6px">@foreach ($x->media as $m)<img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="72" height="72" loading="lazy" style="width:72px;height:72px;object-fit:cover;border-radius:8px">@endforeach</div>@endif
        @if ($x->status === 'approved')
          <div class="mx-row mx-row--wrap" style="gap:6px">
            <a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('social.manage.planning', [$page->slug, 'modifier' => $x->id]) }}#edition">{{ __('Modifier') }}</a>
            <form method="POST" action="{{ route('social.manage.planning.cancel', [$page->slug, $x->id]) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Annuler cette publication ?')) }})">@csrf<button class="mx-btn mx-btn--ghost mx-btn--sm">{{ __('Annuler') }}</button></form>
          </div>
        @endif
      </div>
    @empty
      <p class="mx-small mx-muted">{{ __('Aucune publication programmée.') }}</p>
    @endforelse
  </section>

  <section class="mx-card mx-card__pad" id="edition">
    <form method="POST" action="{{ $e ? route('social.manage.planning.update', [$page->slug, $e->id]) : route('social.manage.planning.store', $page->slug) }}" enctype="multipart/form-data" class="mx-stack" style="gap:10px">@csrf
      <h2 style="font-size:17px">{{ $e ? __('Modifier la publication') : __('Programmer une publication') }}</h2>
      <div class="mx-field"><label class="mx-label" for="pl-body">{{ __('Texte') }}</label>
        <textarea class="mx-textarea" id="pl-body" name="body" required maxlength="{{ $E::MAX_BODY }}" style="min-height:140px">{{ old('body', $e?->body) }}</textarea></div>
      @if ($E::mediaReady())
        @if ($e && $e->media->isNotEmpty())
          <div class="mx-row mx-row--wrap" style="gap:10px">
            @foreach ($e->media as $m)
              <label class="mx-stack mx-xs" style="gap:4px;align-items:center"><img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="72" height="72" style="width:72px;height:72px;object-fit:cover;border-radius:8px">
                <span><input type="checkbox" name="remove_media[]" value="{{ $m->id }}"> {{ __('Retirer') }}</span></label>
            @endforeach
          </div>
        @endif
        <div class="mx-field"><label class="mx-label" for="pl-images">{{ __('Photos (facultatif, :n au plus)', ['n' => $E::MAX_IMAGES]) }}</label>
          <input class="mx-input" id="pl-images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple style="height:auto;padding:8px">
          <p class="mx-help">{{ __('Jamais de patient, de soin, d’ordonnance ni de visage sans accord. Les photos sont réduites et leurs métadonnées (dont la position GPS) retirées.') }}</p></div>
      @endif
      <div class="mx-grid-2">
        <div class="mx-field"><label class="mx-label" for="pl-at">{{ __('Date et heure de publication') }}</label>
          <input class="mx-input" id="pl-at" type="datetime-local" name="publish_at" required value="{{ old('publish_at', $e?->publish_at?->format('Y-m-d\TH:i') ?? $prefill ?? now()->addHour()->startOfHour()->format('Y-m-d\TH:i')) }}"></div>
        @unless ($e)
          <div class="mx-field"><label class="mx-label" for="pl-vis">{{ __('Visibilité') }}</label>
            <select class="mx-select" id="pl-vis" name="visibility"><option value="public">{{ __('Public') }}</option><option value="followers">{{ __('Abonnés seulement') }}</option></select></div>
        @endunless
      </div>
      <label class="mx-check mx-small"><input type="checkbox" name="medical_ack" value="1" required> <span>{{ $ack }}</span></label>
      <div class="mx-row mx-row--wrap" style="gap:6px"><button class="mx-btn mx-btn--primary">{{ $e ? __('Enregistrer') : __('Programmer') }}</button>
        @if ($e)<a class="mx-btn mx-btn--ghost" href="{{ route('social.manage.planning', $page->slug) }}">{{ __('Annuler') }}</a>@endif</div>
      <p class="mx-xs mx-muted">{{ __('Publication à l’heure prévue (au rythme de la tâche planifiée, à quelques minutes près). Pour une vidéo ou un document, passez par « Nouvelle publication ».') }}</p>
    </form>
  </section>

  @if ($canTokens)
    <section class="mx-card mx-card__pad mx-stack" style="gap:10px">
      <h2 style="font-size:17px">{{ __('Assistants autorisés (jetons)') }}</h2>
      <p class="mx-small mx-muted">{{ __('Un jeton permet à un assistant de proposer des publications pour CETTE page seulement. Il ne donne accès à rien d’autre, cesse de fonctionner si vous n’administrez plus la page, et se révoque à tout moment.') }}</p>
      @foreach ($tokens as $t)
        <div class="mx-row mx-between mx-row--wrap" style="gap:8px;border-top:1px solid rgba(15,46,43,.08);padding-top:8px">
          <span style="min-width:0"><b>{{ $t->name }}</b> <span class="mx-xs" dir="ltr" style="font-family:monospace">{{ $t->prefix }}…</span>
            <span class="mx-xs mx-muted" style="display:block">{{ $t->requires_review ? __('Relecture obligatoire') : __('Publication directe') }} ·
              @if ($t->revoked_at){{ __('révoqué le :date', ['date' => $t->revoked_at->format('d/m/Y')]) }}@elseif ($t->expires_at->isPast()){{ __('expiré') }}@else{{ __('valable jusqu’au :date', ['date' => $t->expires_at->format('d/m/Y')]) }}@endif
              @if ($t->last_used_at) · {{ __('dernier usage :when', ['when' => $t->last_used_at->diffForHumans()]) }}@endif</span></span>
          @if ($t->isActive())<form method="POST" action="{{ route('social.manage.planning.tokens.revoke', [$page->slug, $t->id]) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Révoquer ce jeton ?')) }})">@csrf<button class="mx-btn mx-btn--ghost mx-btn--sm">{{ __('Révoquer') }}</button></form>@endif
        </div>
      @endforeach
      <form method="POST" action="{{ route('social.manage.planning.tokens.store', $page->slug) }}" class="mx-stack" style="gap:8px;border-top:1px solid rgba(15,46,43,.08);padding-top:10px">@csrf
        <div class="mx-grid-2">
          <div class="mx-field"><label class="mx-label" for="tk-name">{{ __('Nom du jeton') }}</label>
            <input class="mx-input" id="tk-name" name="name" required minlength="3" maxlength="120" value="{{ old('name') }}" placeholder="{{ __('Ex. : Claude — communication') }}"></div>
          <div class="mx-field"><label class="mx-label" for="tk-days">{{ __('Validité') }}</label>
            <select class="mx-select" id="tk-days" name="days">@foreach ($E::DURATIONS as $d)<option value="{{ $d }}" @selected($d === 90)>{{ trans_choice(':count jour|:count jours', $d, ['count' => $d]) }}</option>@endforeach</select></div>
        </div>
        <label class="mx-check mx-small"><input type="hidden" name="requires_review" value="0"><input type="checkbox" name="requires_review" value="1" checked> <span>{{ __('Relecture obligatoire : chaque proposition attend la validation d’une personne (recommandé).') }}</span></label>
        <label class="mx-check mx-xs mx-muted"><input type="checkbox" name="direct_ack" value="1"> <span>{{ __('Sans relecture seulement : j’assume la responsabilité des textes publiés automatiquement au nom de la page.') }}</span></label>
        <div><button class="mx-btn mx-btn--primary mx-btn--sm">{{ __('Créer le jeton') }}</button></div>
        <p class="mx-xs mx-muted">{{ __('Mode d’emploi pas à pas : page « Développeurs », section « Publication planifiée par un assistant ».') }} <a href="{{ route('developers.api') }}#publication">{{ __('Ouvrir') }}</a></p>
      </form>
    </section>
  @endif

  <section class="mx-card mx-card__pad mx-stack" style="gap:8px">
    <h2 style="font-size:17px">{{ __('Historique récent') }}</h2>
    @forelse ($history as $x)
      <div style="border-top:1px solid rgba(15,46,43,.08);padding-top:8px">
        <p class="mx-xs mx-muted">{{ $dt($x->publish_at) }} · <b>{{ __($SP::STATUSES[$x->status]) }}</b>@if ($x->decision_note) · {{ $x->decision_note }}@endif @if ($x->error) · {{ $x->error }}@endif</p>
        <p class="mx-small" style="overflow-wrap:anywhere">{{ \Illuminate\Support\Str::limit($x->body, 160) }}</p>
        @if ($x->post_id)<a class="mx-xs" href="{{ route('social.post', $x->post_id) }}">{{ __('Voir la publication') }}</a>@endif
      </div>
    @empty
      <p class="mx-small mx-muted">{{ __('Rien pour l’instant.') }}</p>
    @endforelse
  </section>
</x-layouts.social>
