{{-- Planning éditorial de la page et publication par un assistant (lot N3, 2027-01-05). --}}
<x-layouts.tenant :title="__('Planning éditorial')">
  @php
    $SP = \App\Models\Social\ScheduledPost::class;
    $E = \App\Services\Social\EditorialService::class;
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $dt = fn ($d) => $d->translatedFormat('d M Y · H:i');
    $e = $edit;
    $ack = __('Je confirme : aucune donnée médicale ni nom d’adhérent.');
  @endphp
  <p><a href="{{ route('social-presence.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Réseau social') }}</a></p>
  <x-tenant.hero icon="history" :kicker="__('Réseau social')" tone="brand">
    <x-slot:title>{{ __('Planning éditorial') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Programmez vos publications à l’avance. Un assistant (Claude, ChatGPT…) peut aussi en proposer avec un jeton : elles attendent votre validation avant d’être publiées.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $er)<li>{{ $er }}</li>@endforeach</ul></div>@endif

  @if ($newToken)
    <div class="mt-6 rounded-md border border-pine/30 bg-pine/5 p-4 text-sm">
      <p class="font-semibold">{{ __('Votre jeton (affiché une seule fois) :') }}</p>
      <p class="mt-2 break-all rounded-md border border-ink/10 bg-white px-3 py-2 font-mono text-xs" dir="ltr">{{ $newToken }}</p>
      <p class="mt-3 font-semibold">{{ __('ChatGPT (GPT personnalisé → Actions)') }}</p>
      <p class="text-ink/70">{{ __('Importer le schéma depuis :url ; authentification « Clé API », type « Bearer », coller le jeton.', ['url' => $base . '/openapi.json']) }}</p>
      <p class="mt-3 font-semibold">{{ __('Claude (connecteur MCP)') }}</p>
      <p class="text-ink/70">{{ __('Claude Desktop ou Claude Code : adresse :url avec l’en-tête « Authorization: Bearer » + le jeton.', ['url' => $base . '/mcp']) }}</p>
      <p class="text-ink/70">{{ __('claude.ai (connecteur personnalisé, sans en-tête) : adresse ci-dessous. Elle contient le jeton : ne la partagez pas.') }}</p>
      <p class="mt-1 break-all rounded-md border border-ink/10 bg-white px-3 py-2 font-mono text-xs" dir="ltr">{{ $base }}/mcp/{{ $newToken }}</p>
    </div>
  @endif

  <x-tenant.panel class="mt-6" :title="__('Calendrier éditorial')" icon="history">
    <div class="px-5 pb-5 sm:px-6">@include('partials.editorial-calendar')</div>
  </x-tenant.panel>

  <div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-tenant.panel :title="__('À valider (:count)', ['count' => $proposed->count()])" icon="inbox">
      @if ($proposed->isEmpty())
        <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucune proposition en attente.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
          @foreach ($proposed as $x)
            <li class="py-3 text-sm">
              <p class="text-xs text-ink/55">{{ $dt($x->publish_at) }} · {{ __($SP::SOURCES[$x->source]) }}@if ($x->token) · {{ $x->token->name }}@endif @if ($x->ai_assisted) · {{ __('Rédigé avec l’aide de l’IA') }}@endif</p>
              <p class="mt-1 rounded-md bg-paper p-3" style="white-space:pre-line;overflow-wrap:anywhere">{{ $x->body }}</p>
              @if ($x->relationLoaded('media') && $x->media->isNotEmpty())<div class="mt-2 flex flex-wrap gap-2">@foreach ($x->media as $m)<img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="64" height="64" loading="lazy" class="rounded-md" style="width:64px;height:64px;object-fit:cover">@endforeach</div>@endif
              <form method="POST" action="{{ route('social-presence.planning.approve', $x->id) }}" class="mt-2 space-y-2">@csrf
                <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="medical_ack" value="1" required> <span>{{ $ack }}</span></label>
                <div class="flex flex-wrap gap-2"><button class="rounded-md bg-pine px-3 py-1.5 text-xs font-medium text-white">{{ __('Valider') }}</button>
                  <a href="{{ route('social-presence.planning', ['modifier' => $x->id]) }}#edition" class="rounded-md border border-ink/15 px-3 py-1.5 text-xs">{{ __('Corriger') }}</a></div>
              </form>
              <form method="POST" action="{{ route('social-presence.planning.reject', $x->id) }}" class="mt-2 flex flex-wrap gap-2">@csrf
                <input name="note" required minlength="5" maxlength="500" placeholder="{{ __('Motif du refus') }}" class="min-w-0 flex-1 rounded-md border border-ink/15 px-2 py-1 text-xs">
                <button class="rounded-md border border-clay/30 px-3 py-1.5 text-xs text-clay">{{ __('Refuser') }}</button>
              </form>
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>

    <x-tenant.panel :title="__('Programmées (:count)', ['count' => $upcoming->count()])" icon="history">
      @if ($upcoming->isEmpty())
        <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucune publication programmée.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
          @foreach ($upcoming as $x)
            <li class="py-3 text-sm">
              <p class="text-xs text-ink/55">{{ $dt($x->publish_at) }} · {{ __($SP::STATUSES[$x->status]) }}@if ($x->ai_assisted) · {{ __('Rédigé avec l’aide de l’IA') }}@endif @if ($x->decided_by_name) · {{ __('validée par :name', ['name' => $x->decided_by_name]) }}@endif</p>
              <p class="mt-1" style="white-space:pre-line;overflow-wrap:anywhere">{{ \Illuminate\Support\Str::limit($x->body, 400) }}</p>
              @if ($x->relationLoaded('media') && $x->media->isNotEmpty())<div class="mt-2 flex flex-wrap gap-2">@foreach ($x->media as $m)<img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="64" height="64" loading="lazy" class="rounded-md" style="width:64px;height:64px;object-fit:cover">@endforeach</div>@endif
              @if ($x->status === 'approved')
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                  <a href="{{ route('social-presence.planning', ['modifier' => $x->id]) }}#edition" class="rounded-md border border-ink/15 px-3 py-1.5">{{ __('Modifier') }}</a>
                  <form method="POST" action="{{ route('social-presence.planning.cancel', $x->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Annuler cette publication ?')) }})">@csrf<button class="rounded-md border border-ink/15 px-3 py-1.5 text-clay">{{ __('Annuler') }}</button></form>
                </div>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>

    <div id="edition"><x-tenant.panel :title="$e ? __('Modifier la publication') : __('Programmer une publication')" icon="plus">
      <form method="POST" action="{{ $e ? route('social-presence.planning.update', $e->id) : route('social-presence.planning.store') }}" enctype="multipart/form-data" class="space-y-3 px-5 pb-5 sm:px-6">@csrf
        <label class="block text-sm font-medium">{{ __('Texte') }}<textarea name="body" required maxlength="{{ $E::MAX_BODY }}" rows="6" class="{{ $f }}">{{ old('body', $e?->body) }}</textarea></label>
        @if ($E::mediaReady())
          @if ($e && $e->media->isNotEmpty())
            <div class="flex flex-wrap gap-3">
              @foreach ($e->media as $m)
                <label class="text-center text-xs"><img src="{{ $m->thumbUrl() }}" alt="{{ __('Photo :n', ['n' => $loop->iteration]) }}" width="64" height="64" class="rounded-md" style="width:64px;height:64px;object-fit:cover">
                  <span class="mt-1 block"><input type="checkbox" name="remove_media[]" value="{{ $m->id }}"> {{ __('Retirer') }}</span></label>
              @endforeach
            </div>
          @endif
          <label class="block text-sm font-medium">{{ __('Photos (facultatif, :n au plus)', ['n' => $E::MAX_IMAGES]) }}<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="{{ $f }}"></label>
          <p class="text-xs text-ink/55">{{ __('Jamais de patient, de soin, d’ordonnance ni de visage sans accord. Les photos sont réduites et leurs métadonnées (dont la position GPS) retirées.') }}</p>
        @endif
        <label class="block text-sm font-medium">{{ __('Date et heure de publication') }}<input type="datetime-local" name="publish_at" required value="{{ old('publish_at', $e?->publish_at?->format('Y-m-d\TH:i') ?? $prefill ?? now()->addHour()->startOfHour()->format('Y-m-d\TH:i')) }}" class="{{ $f }}"></label>
        @unless ($e)
          <label class="block text-sm font-medium">{{ __('Visibilité') }}<select name="visibility" class="{{ $f }}"><option value="public">{{ __('Public') }}</option><option value="followers">{{ __('Abonnés seulement') }}</option></select></label>
        @endunless
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="medical_ack" value="1" required> <span>{{ $ack }}</span></label>
        <div class="flex flex-wrap gap-2"><button class="rounded-md bg-brand-700 px-4 py-2 text-sm font-medium text-white">{{ $e ? __('Enregistrer') : __('Programmer') }}</button>
          @if ($e)<a href="{{ route('social-presence.planning') }}" class="rounded-md border border-ink/15 px-4 py-2 text-sm">{{ __('Annuler') }}</a>@endif</div>
        <p class="text-xs text-ink/55">{{ __('Publication à l’heure prévue (au rythme de la tâche planifiée, à quelques minutes près). Pour une vidéo ou un document, passez par « Nouvelle publication ».') }}</p>
      </form>
    </x-tenant.panel></div>

    <x-tenant.panel :title="__('Assistants autorisés (jetons)')" icon="lock">
      <div class="space-y-4 px-5 pb-5 text-sm sm:px-6">
        <p class="text-ink/70">{{ __('Un jeton permet à un assistant de proposer des publications pour CETTE page seulement. Il ne donne accès à aucune autre donnée de la mutuelle. Révocable à tout moment.') }}</p>
        @if ($tokens->isNotEmpty())
          <ul class="divide-y divide-ink/5">
            @foreach ($tokens as $t)
              <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                <span class="min-w-0"><b>{{ $t->name }}</b> <span class="font-mono text-xs" dir="ltr">{{ $t->prefix }}…</span>
                  <span class="block text-xs text-ink/55">{{ $t->requires_review ? __('Relecture obligatoire') : __('Publication directe') }} ·
                    @if ($t->revoked_at){{ __('révoqué le :date', ['date' => $t->revoked_at->format('d/m/Y')]) }}@elseif ($t->expires_at->isPast()){{ __('expiré') }}@else{{ __('valable jusqu’au :date', ['date' => $t->expires_at->format('d/m/Y')]) }}@endif
                    @if ($t->last_used_at) · {{ __('dernier usage :when', ['when' => $t->last_used_at->diffForHumans()]) }}@endif</span></span>
                @if ($t->isActive())<form method="POST" action="{{ route('social-presence.planning.tokens.revoke', $t->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Révoquer ce jeton ?')) }})">@csrf<button class="rounded-md border border-clay/30 px-3 py-1.5 text-xs text-clay">{{ __('Révoquer') }}</button></form>@endif
              </li>
            @endforeach
          </ul>
        @endif
        <form method="POST" action="{{ route('social-presence.planning.tokens.store') }}" class="space-y-3 rounded-md border border-ink/10 p-3">@csrf
          <label class="block font-medium">{{ __('Nom du jeton') }}<input name="name" required minlength="3" maxlength="120" value="{{ old('name') }}" placeholder="{{ __('Ex. : Claude — communication') }}" class="{{ $f }}"></label>
          <label class="block font-medium">{{ __('Validité') }}<select name="days" class="{{ $f }}">@foreach ($E::DURATIONS as $d)<option value="{{ $d }}" @selected($d === 90)>{{ trans_choice(':count jour|:count jours', $d, ['count' => $d]) }}</option>@endforeach</select></label>
          <label class="flex items-start gap-2"><input type="hidden" name="requires_review" value="0"><input type="checkbox" name="requires_review" value="1" checked> <span>{{ __('Relecture obligatoire : chaque proposition attend la validation d’une personne (recommandé).') }}</span></label>
          <label class="flex items-start gap-2 text-xs text-ink/70"><input type="checkbox" name="direct_ack" value="1"> <span>{{ __('Sans relecture seulement : la mutuelle assume la responsabilité des textes publiés automatiquement.') }}</span></label>
          <button class="rounded-md bg-brand-700 px-4 py-2 font-medium text-white">{{ __('Créer le jeton') }}</button>
        </form>
      </div>
    </x-tenant.panel>
  </div>

  <x-tenant.panel class="mt-6" :title="__('Historique récent')" icon="list">
    @if ($history->isEmpty())
      <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Rien pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 text-sm sm:px-6">
        @foreach ($history as $x)
          <li class="py-2"><span class="text-xs text-ink/55">{{ $dt($x->publish_at) }} · <b>{{ __($SP::STATUSES[$x->status]) }}</b>@if ($x->decision_note) · {{ $x->decision_note }}@endif @if ($x->error) · {{ $x->error }}@endif</span>
            <span class="block" style="overflow-wrap:anywhere">{{ \Illuminate\Support\Str::limit($x->body, 160) }}</span>
            @if ($x->post_id)<a href="{{ rtrim((string) config('app.url'), '/') }}/publications/{{ $x->post_id }}" target="_blank" rel="noopener" class="text-xs text-brand-700 hover:underline">{{ __('Voir la publication ↗') }}</a>@endif</li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
</x-layouts.tenant>
