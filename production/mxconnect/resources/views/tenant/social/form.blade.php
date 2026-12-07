@php
  $field = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm focus:border-pine focus:outline-none';
  $central = rtrim(config('app.url'), '/');
  $editing = $post->exists;
  $types = collect(\App\Http\Controllers\Tenant\SocialPresenceController::POST_TYPES)->mapWithKeys(fn ($t) => [$t => __(\App\Models\Social\Post::TYPES[$t])]);
@endphp
<x-layouts.tenant :title="$editing ? 'Modifier la publication' : 'Nouvelle publication'">
  <h1 class="text-2xl font-semibold tracking-tight">{{ $editing ? __('Modifier la publication') : __('Nouvelle publication') }}</h1>
  @if ($post->status === 'hidden')<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ __('Cette publication a été masquée par la modération du réseau. Vous pouvez la corriger ; contactez l\'administration du réseau pour la réafficher.') }}</div>@endif
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('social-presence.update', $post->id) : route('social-presence.store') }}" class="mt-6 max-w-3xl space-y-4 rounded-lg border border-ink/10 bg-white p-5">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-medium">{{ __('Type') }}
        <select name="type" class="{{ $field }}" id="sp-type">@foreach ($types as $k => $v)<option value="{{ $k }}" @selected(old('type', $post->type) === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block text-sm font-medium">{{ __('Thème (facultatif)') }}
        <select name="category" class="{{ $field }}"><option value="">—</option>@foreach (\App\Models\Social\Post::ACTIVITY_CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(old('category', $post->category) === $k)>{{ __($v) }}</option>@endforeach</select></label>
    </div>
    <label class="block text-sm font-medium">{{ __('Texte') }}<textarea name="body" rows="7" maxlength="5000" class="{{ $field }}">{{ old('body', $post->body) }}</textarea></label>
    <div class="grid gap-4 sm:grid-cols-2" data-for="evenement">
      <label class="block text-sm font-medium">{{ __('Date et heure de l\'événement') }}<input type="datetime-local" name="event_starts_at" value="{{ old('event_starts_at', $post->event_starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $field }}"></label>
      <label class="block text-sm font-medium">{{ __('Lieu') }}<input name="event_location" maxlength="180" value="{{ old('event_location', $post->event_location) }}" class="{{ $field }}"></label>
    </div>
    @php $evs = \App\Services\Social\EventService::ready() && $post->exists ? $post->eventSetting : null; @endphp
    @if (\App\Services\Social\EventService::ready())
      <fieldset class="rounded-md border border-ink/10 p-4" data-for="evenement">
        <legend class="px-1 text-sm font-semibold">{{ __('Inscriptions (type « Événement » seulement)') }}</legend>
        <div class="grid gap-4 sm:grid-cols-2">
          <label class="block text-sm font-medium">{{ __('Format') }}
            <select name="event_format" class="{{ $field }}">@foreach (\App\Models\Social\EventSetting::FORMATS as $k => $v)<option value="{{ $k }}" @selected(old('event_format', $evs?->format ?? 'in_person') === $k)>{{ __($v) }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('Lien de connexion (en ligne)') }}<input type="url" name="event_online_url" maxlength="500" value="{{ old('event_online_url', $evs?->online_url) }}" class="{{ $field }}" placeholder="https://"></label>
          <label class="block text-sm font-medium">{{ __('Fin de l’événement (facultatif)') }}<input type="datetime-local" name="event_ends_at" value="{{ old('event_ends_at', $evs?->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $field }}"></label>
          <label class="block text-sm font-medium">{{ __('Nombre de places (vide = sans limite)') }}<input type="number" min="1" max="100000" name="event_capacity" value="{{ old('event_capacity', $evs?->capacity) }}" class="{{ $field }}"></label>
          <label class="block text-sm font-medium">{{ __('Clôture des inscriptions (vide = au début)') }}<input type="datetime-local" name="event_closes_at" value="{{ old('event_closes_at', $evs?->registration_closes_at?->format('Y-m-d\TH:i')) }}" class="{{ $field }}"></label>
          <label class="mt-6 flex items-center gap-2 text-sm font-medium"><input type="hidden" name="event_registration" value="0"><input type="checkbox" name="event_registration" value="1" @checked(old('event_registration', $evs?->registration_open))> {{ __('Ouvrir les inscriptions') }}</label>
        </div>
        <p class="mt-2 text-xs text-ink/50">{{ __('Les membres s’inscrivent depuis la publication et reçoivent une confirmation puis un rappel la veille. Le lien de connexion n’est montré qu’aux inscrits. Vous voyez le nom des inscrits, rien d’autre. Aucun paiement.') }}</p>
      </fieldset>
    @endif
    <label class="block text-sm font-medium">{{ __('Lien (facultatif, obligatoire pour le type « Lien »)') }}<input type="url" name="link_url" maxlength="500" value="{{ old('link_url', $post->link_url) }}" class="{{ $field }}" placeholder="https://"></label>

    <div class="text-sm">
      <div class="font-medium">{{ __('Images (JPEG, PNG, WebP ou GIF — 6 maximum, 6 Mo chacune, converties en WebP)') }}</div>
      @if ($editing && $post->media->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-3">
          @foreach ($post->media as $m)
            <label class="text-xs"><img src="{{ $central . $m->thumbUrl() }}" alt="" class="h-20 w-20 rounded object-cover"><span class="mt-1 flex items-center gap-1"><input type="checkbox" name="remove_media[]" value="{{ $m->id }}"> {{ __('Retirer') }}</span></label>
          @endforeach
        </div>
      @endif
      <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="mt-2 block text-xs">
      <p class="mt-1 text-xs text-ink/45">{{ __('Les métadonnées des photos (position GPS, appareil) sont supprimées automatiquement. N\'utilisez une photo de personne qu\'avec son accord.') }}</p>
    </div>

    <div class="text-sm">
      <div class="font-medium">{{ __('Documents PDF publics (rapport, affiche, compte rendu — 3 maximum, :size Mo chacun)', ['size' => round(\App\Services\Social\DocumentService::maxKb() / 1024)]) }}</div>
      @if ($editing && $post->documents->isNotEmpty())
        <ul class="mt-2 space-y-1">@foreach ($post->documents as $d)<li class="text-ink/70">{{ $d->title }} <span class="text-xs text-ink/45">({{ $d->sizeLabel() }})</span></li>@endforeach</ul>
        <p class="mt-1 text-xs text-ink/45">{{ __('Pour changer les documents, supprimez la publication et publiez-la à nouveau.') }}</p>
      @elseif (! $editing)
        <input type="file" name="documents[]" multiple accept="application/pdf" class="mt-2 block text-xs">
        <label class="mt-2 flex items-start gap-2 text-xs"><input type="checkbox" name="documents_public" value="1" class="mt-0.5"> <span>{{ __('Les documents joints sont publics et ne contiennent aucune donnée médicale ou personnelle d’adhérent.') }}</span></label>
      @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-medium">{{ __('Visibilité') }}
        <select name="visibility" class="{{ $field }}"><option value="public" @selected(old('visibility', $post->visibility) === 'public')>{{ __('Public — tout le monde') }}</option><option value="followers" @selected(old('visibility', $post->visibility) === 'followers')>{{ __('Abonnés uniquement') }}</option></select></label>
      <label class="block text-sm font-medium">{{ __('Statut') }}
        <select name="status" class="{{ $field }}"><option value="published" @selected(in_array(old('status', $post->status), ['published', 'hidden'], true))>{{ __('Publier maintenant') }}</option><option value="draft" @selected(in_array(old('status', $post->status), ['draft', 'archived'], true))>{{ __('Brouillon') }}</option></select></label>
    </div>
    <label class="flex items-start gap-2 rounded-md bg-mist px-3 py-2 text-sm"><input type="checkbox" name="medical_ack" value="1" class="mt-1" required> <span>{{ __('Je confirme que cette publication ne contient aucune donnée médicale ou personnelle d\'adhérent (nom de malade, diagnostic, dossier, numéro d\'adhérent…).') }}</span></label>
    <div class="flex gap-3">
      <button class="rounded-md bg-pine px-5 py-2 text-sm font-medium text-white hover:bg-navy">{{ $editing ? __('Enregistrer') : __('Publier') }}</button>
      <a href="{{ route('social-presence.index') }}" class="px-3 py-2 text-sm text-ink/60 hover:underline">{{ __('Annuler') }}</a>
    </div>
  </form>
</x-layouts.tenant>
