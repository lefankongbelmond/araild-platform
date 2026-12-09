@php
  $viewer = auth('member')->user();
  $followUrl = route('social.follow', $mutual->slug);
  $place = collect([$mutual->city, $mutual->region, $mutual->country?->name])->filter()->implode(', ');
  $catLabel = __(\App\Models\Social\MutualProfile::CATEGORIES[$profile->category ?? 'mutuelle'] ?? 'Mutuelle de santé');
  $isPage = $isPage ?? false; $isOwner = $isOwner ?? false;
@endphp
<x-layouts.social :title="$mutual->name" active="organisations">
  <x-slot:head>
    <meta property="og:title" content="{{ $mutual->name }} · MX-CONNECT">
    <meta property="og:description" content="{{ $profile->tagline ?: $catLabel . ($place ? ' — ' . $place : '') }}">
  </x-slot:head>

  <section class="mx-card" style="overflow:hidden">
    <div @class(['mx-cover', 'has-img' => $profile->cover_path]) @if($profile->cover_path) style="background-image:url('{{ $profile->coverUrl() }}')" @endif></div>
    <div class="mx-profilehead">
      <div class="mx-profilehead__top">
        <x-mx.avatar :src="$profile->logoUrl()" :name="$mutual->name" org size="lg" />
        <div class="mx-profilehead__actions">
          @if ($viewer)
            <button class="mx-btn mx-btn--primary" data-follow="{{ $followUrl }}" @class(['is-on' => $following])>{{ $following ? __('Suivi') : __('Suivre') }}</button>
          @else
            <a class="mx-btn mx-btn--primary" href="{{ route('social.login') }}">{{ __('Suivre') }}</a>
          @endif
          @if (! ($canPublish ?? false) && ! $profile->is_demo)
            <a class="mx-btn mx-btn--ghost mx-btn--engage" href="{{ $viewer ? route('social.request.create', ['type' => 'engagement', 'page' => $mutual->slug]) : route('social.login') }}"><x-mx.icon name="hand" :size="16"/> {{ __('Je m’engage') }}</a>
            <a class="mx-btn mx-btn--ghost mx-btn--support" href="{{ $viewer ? route('social.request.create', ['type' => 'support', 'page' => $mutual->slug]) : route('social.login') }}"><x-mx.icon name="gift" :size="16"/> {{ __('Soutenir') }}</a>
          @endif
          @if ($isOwner)
            <a class="mx-btn mx-btn--ghost" href="{{ route('social.pages.edit', $mutual->slug) }}"><x-mx.icon name="edit" :size="16"/> {{ __('Modifier la page') }}</a>
          @else
            <a class="mx-btn mx-btn--ghost" href="{{ route('social.mutual', [$mutual->slug, 'onglet' => 'contact']) }}"><x-mx.icon name="mail" :size="16"/> {{ __('Contacter') }}</a>
          @endif
          @if ($offer)<a class="mx-btn mx-btn--ghost" href="{{ route('social.mutual', [$mutual->slug, 'onglet' => 'offres']) }}"><x-mx.icon name="gift" :size="16"/> {{ __('Offres') }}</a>@endif
          @if ($canPublish ?? false)
            <a class="mx-btn mx-btn--ghost" href="{{ route('social.manage.projects', $mutual->slug) }}"><x-mx.icon name="target" :size="16"/> {{ __('Projets et offres') }}</a>
          @endif
          <details class="mx-menu">
            <summary class="mx-btn mx-btn--ghost" aria-label="{{ __('Plus d\'options') }}"><x-mx.icon name="more" :size="16"/></summary>
            <div class="mx-menu__list">
              <button type="button" data-copy="{{ route('social.mutual', $mutual->slug) }}"><x-mx.icon name="link" :size="18"/> {{ __('Copier le lien') }}</button>
              @if ($viewer)
                <form method="POST" action="{{ route('social.mute', $mutual->slug) }}">@csrf<button><x-mx.icon name="eye-off" :size="18"/> {{ $muted ? __('Réafficher dans mon fil') : __('Masquer de mon fil') }}</button></form>
                @unless ($canPublish ?? false)
                  <button type="button" class="is-danger" data-report="{{ route('social.mutual.report', $mutual->slug) }}"><x-mx.icon name="flag" :size="18"/> {{ __('Signaler cette page') }}</button>
                @endunless
              @endif
            </div>
          </details>
        </div>
      </div>
      <div>
        <h1 style="font-size:24px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">{{ $mutual->name }}
          @if ($mutual->isVerified())<span class="mx-verified-pill" title="{{ __('Organisation vérifiée par l’administration du réseau MX-CONNECT') }}"><x-mx.icon name="verified" :size="14"/> {{ __('Organisation vérifiée') }}</span>@endif
          @if ($profile->is_demo)<span class="mx-demo-ribbon" title="{{ __('Organisation fictive de démonstration') }}">{{ __('Démo') }}</span>@endif
        </h1>
        <p class="mx-small mx-muted">{{ $catLabel }}@if($isPage) · {{ __('Page créée par un membre') }} @endif @if($place) · <x-mx.icon name="pin" :size="14"/> {{ $place }}@endif</p>
        @if ($profile->tagline)<p style="margin-top:8px">{{ $profile->tagline }}</p>@endif
        @if (! empty($profile->domains))<div class="mx-dtags" style="margin-top:8px">@foreach ($profile->domains as $d)@if(\App\Support\SocialDomains::label($d))<a class="mx-dtag" href="{{ route('social.discover', ['domaine' => $d]) }}">{{ __(\App\Support\SocialDomains::label($d)) }}</a>@endif @endforeach</div>@endif
      </div>
      <div class="mx-statgrid">
        <div><b data-followers="{{ $followUrl }}">{{ number_format($stats['followers'], 0, ',', ' ') }}</b><span>{{ __('Abonnés') }}</span></div>
        <div><b>{{ number_format($stats['posts'], 0, ',', ' ') }}</b><span>{{ __('Publications') }}</span></div>
        <a href="{{ route('social.mutual', [$mutual->slug, 'onglet' => 'projets']) }}" style="color:inherit"><div><b>{{ $stats['projects'] }}</b><span>{{ __('Projets') }}</span></div></a>
      </div>
      <p class="mx-xs mx-muted"><x-mx.icon name="shield" :size="13"/> @if($isPage) {{ __('S’abonner à cette page permet de voir ses actualités dans votre fil.') }} @else {{ __('Suivre une mutuelle permet de voir ses actualités. Ce n\'est pas une adhésion.') }} @endif</p>
    </div>
    <nav class="mx-tabs" aria-label="{{ __('Sections de la page') }}">
      @foreach ($tabs as $k => $v)
        <a href="{{ route('social.mutual', [$mutual->slug, 'onglet' => $k === 'publications' ? null : $k]) }}" @class(['is-active' => $tab === $k])>{{ __($v) }}</a>
      @endforeach
    </nav>
  </section>

  @if ($tab === 'a-propos')
      <section class="mx-card mx-card__pad mx-stack">
        <h2 class="mx-card__title">{{ __('À propos') }}</h2>
        @if ($profile->description)<p>{!! nl2br(e($profile->description)) !!}</p>@endif
        @if ($profile->mission)<h3 style="font-size:15px">{{ __('Mission') }}</h3><p>{!! nl2br(e($profile->mission)) !!}</p>@endif
        @if (! $profile->description && ! $profile->mission)<p class="mx-muted mx-small">{{ __('Cette mutuelle n\'a pas encore complété sa présentation.') }}</p>@endif
        @if (! empty($profile->services))
          <h3 style="font-size:15px">{{ __('Services') }}</h3>
          <div class="mx-chips" style="flex-wrap:wrap">@foreach ($profile->services as $s)<span class="mx-chip">{{ $s }}</span>@endforeach</div>
        @endif
        <dl class="mx-kv">
          <dt>{{ __('Catégorie') }}</dt><dd>{{ $catLabel }}</dd>
          @if ($place)<dt>{{ __('Localisation') }}</dt><dd>{{ $place }}</dd>@endif
          @if ($profile->coverage_zone)<dt>{{ __('Zone couverte') }}</dt><dd>{{ $profile->coverage_zone }}</dd>@endif
          <dt>{{ __('Statut réseau') }}</dt><dd>{{ $isPage ? __('Page créée par un membre (non vérifiée)') : ($mutual->isVerified() ? __('Agréée sur MX-CONNECT') : __('En cours de vérification')) }}</dd>
          @if ($mutual->approved_at)<dt>{{ __('Membre depuis') }}</dt><dd>{{ $mutual->approved_at->translatedFormat('F Y') }}</dd>@endif
        </dl>
      </section>
      @if (($careProviders ?? collect())->isNotEmpty())
        <section class="mx-card mx-card__pad mx-stack">
          <h2 class="mx-card__title">{{ __('Établissements conventionnés') }}</h2>
          <ul class="mx-stack" style="list-style:none;margin:0;padding:0">
            @foreach ($careProviders as $cp)
              <li><a href="{{ route('social.provider', $cp->id) }}" style="font-weight:600">{{ $cp->name }}</a> <span class="mx-small mx-muted">· {{ __(\App\Models\Central\CareProvider::TYPES[$cp->type] ?? 'Autre') }}@if ($cp->locality) · {{ $cp->locality }}@endif</span></li>
            @endforeach
          </ul>
          <p class="mx-xs mx-muted">{{ __('Seuls les établissements qui ont choisi de figurer dans l’annuaire sont listés.') }} <a href="{{ route('social.providers') }}">{{ __('Tous les établissements de soins') }}</a></p>
        </section>
      @endif
  @elseif ($tab === 'offres')
      <section class="mx-card mx-card__pad mx-stack">
        <h2 class="mx-card__title">{{ __('Offres de couverture') }}</h2>
        @if ($profile->is_demo)<p class="mx-alert mx-alert--warn">{{ __('Organisation fictive de démonstration : l’adhésion en ligne n’est pas possible.') }}</p>@endif
        @if ($offer)
          @php $cur = $offer->currency; @endphp
          <dl class="mx-kv">
            @if ($offer->monthly_contribution_min_minor !== null)
              <dt>{{ __('Cotisation mensuelle') }}</dt>
              <dd><b>{{ $cur ? $cur->format($offer->monthly_contribution_min_minor) : $offer->monthly_contribution_min_minor }}</b>@if ($offer->monthly_contribution_max_minor > $offer->monthly_contribution_min_minor) – {{ $cur ? $cur->format($offer->monthly_contribution_max_minor) : $offer->monthly_contribution_max_minor }}@endif</dd>
            @endif
            @if ($offer->membership_fee_min_minor !== null)<dt>{{ __('Droit d\'adhésion') }}</dt><dd>{{ $cur ? $cur->format($offer->membership_fee_min_minor) : $offer->membership_fee_min_minor }}</dd>@endif
            @if ($offer->coverage_min !== null)<dt>{{ __('Taux de prise en charge') }}</dt><dd>{{ rtrim(rtrim(number_format($offer->coverage_min, 2, ',', ''), '0'), ',') }} % – {{ rtrim(rtrim(number_format($offer->coverage_max, 2, ',', ''), '0'), ',') }} %</dd>@endif
            <dt>{{ __('Garanties') }}</dt><dd>{{ $offer->guarantees_count }}</dd>
          </dl>
          @if ($offer->highlights)<ul class="mx-small" style="padding-left:18px">@foreach ((array) $offer->highlights as $h)<li>{{ is_array($h) ? implode(' — ', $h) : $h }}</li>@endforeach</ul>@endif
          <p class="mx-xs mx-muted">{{ $offer->synced_at ? __('Informations publiées par la mutuelle, mises à jour le :date.', ['date' => $offer->synced_at->format('d/m/Y')]) : __('Informations publiées par la mutuelle.') }} {{ __('Le détail des garanties et les conditions sont à confirmer auprès de la mutuelle.') }}</p>
          <div class="mx-row mx-row--wrap">
            @if (! $profile->is_demo)<a class="mx-btn mx-btn--primary" href="{{ route('social.adhesion.create', $mutual->slug) }}">{{ __('Demander l’adhésion') }}</a>@endif
            <a class="mx-btn mx-btn--ghost" href="{{ route('comparator') }}">{{ __('Comparer les offres') }}</a>
          </div>
        @else
          <p class="mx-muted mx-small">{{ __('Cette mutuelle n\'a pas encore publié d\'offre en ligne. Vous pouvez la contacter pour connaître ses formules.') }}</p>
          <p class="mx-row mx-row--wrap">
            @if (! $profile->is_demo)<a class="mx-btn mx-btn--primary" href="{{ route('social.adhesion.create', $mutual->slug) }}">{{ __('Demander l’adhésion') }}</a>@endif
            <a class="mx-btn mx-btn--ghost" href="{{ route('social.mutual', [$mutual->slug, 'onglet' => 'contact']) }}">{{ __('Poser une question') }}</a>
          </p>
        @endif
      </section>
  @elseif ($tab === 'projets')
      <section class="mx-stack">
        <div class="mx-row mx-between mx-row--wrap" style="gap:8px;padding:0 4px">
          <h2 class="mx-card__title">{{ __('Projets de :name', ['name' => $mutual->name]) }}</h2>
          @if ($canPublish ?? false)<a class="mx-btn mx-btn--primary mx-btn--sm" href="{{ route('social.manage.project.create', $mutual->slug) }}"><x-mx.icon name="plus" :size="16"/> {{ __('Nouveau projet') }}</a>@endif
        </div>
        @forelse ($projects as $p)
          @include('social.projects._card', ['p' => $p->setRelation('mutual', $mutual)])
        @empty
          @include('social.partials.empty', ['icon' => 'target', 'title' => 'Aucun projet publié', 'text' => $mutual->name . ' n’a pas encore présenté de projet.'])
        @endforelse
        {{ $projects->links('social.partials.pagination') }}
      </section>
  @elseif ($tab === 'opportunites')
      <section class="mx-stack">
        <div class="mx-row mx-between mx-row--wrap" style="gap:8px;padding:0 4px">
          <h2 class="mx-card__title">{{ __('Emplois et opportunités') }}</h2>
          @if ($canPublish ?? false)<a class="mx-btn mx-btn--primary mx-btn--sm" href="{{ route('social.manage.opportunity.create', $mutual->slug) }}"><x-mx.icon name="plus" :size="16"/> {{ __('Nouvelle offre') }}</a>@endif
        </div>
        @forelse ($opportunities as $o)
          @include('social.opportunities._card', ['o' => $o->setRelation('mutual', $mutual)])
        @empty
          @include('social.partials.empty', ['icon' => 'briefcase', 'title' => 'Aucune offre ouverte', 'text' => $mutual->name . ' n’a pas d’offre ouverte pour le moment.', 'action' => ['Toutes les opportunités du réseau', route('social.opportunities')]])
        @endforelse
        {{ $opportunities->links('social.partials.pagination') }}
      </section>
  @elseif ($tab === 'photos')
      <section class="mx-card mx-card__pad mx-stack">
        <h2 class="mx-card__title">{{ __('Photos de :name', ['name' => $mutual->name]) }}</h2>
        @if ($photos->isEmpty())
          <p class="mx-small mx-muted">{{ __('Aucune photo publiée pour le moment.') }}</p>
        @else
          <div class="mx-album">
            @foreach ($photos as $ph)
              <a href="{{ route('social.post', $ph->post_id) }}" aria-label="{{ __('Voir la publication de cette photo') }}"><img src="{{ $ph->thumbUrl() }}" alt="Photo publiée par {{ $mutual->name }}" loading="lazy"></a>
            @endforeach
          </div>
          {{ $photos->links('social.partials.pagination') }}
        @endif
      </section>
  @elseif ($tab === 'questions')
      <section class="mx-card mx-card__pad mx-stack" id="questions">
        <h2 class="mx-card__title">{{ __('Questions fréquentes') }}</h2>
        @if ($faq->isEmpty())
          <p class="mx-small mx-muted">{{ __(':name n’a pas encore publié de questions fréquentes.', ['name' => $mutual->name]) }}</p>
        @else
          @foreach (\App\Models\Social\FaqEntry::TOPICS as $topic => $label)
            @if ($faq->has($topic))
              <h3 style="font-size:15px;margin:6px 0 0;color:var(--mx-heading)">{{ __($label) }}</h3>
              @foreach ($faq[$topic] as $q)
                <details id="question-{{ $q->id }}" style="border-bottom:1px solid var(--mx-border);padding:10px 0"><summary style="font-weight:600;cursor:pointer;color:var(--mx-heading)">{{ $q->question }}</summary><p class="mx-small" style="margin:8px 0 0;line-height:1.55;white-space:pre-line">{{ $q->answer }}</p></details>
              @endforeach
            @endif
          @endforeach
        @endif
        <p class="mx-small mx-muted">{{ __('Ces réponses sont générales. Pour votre situation personnelle, écrivez à la mutuelle.') }} <a href="{{ route('social.mutual', [$mutual->slug, 'onglet' => 'contact']) }}">{{ __('Poser une question') }}</a></p>
      </section>
  @elseif ($tab === 'contact')
      <section class="mx-card mx-card__pad mx-stack">
        <h2 class="mx-card__title">{{ __('Contacter :name', ['name' => $mutual->name]) }}</h2>
        @if ($profile->phone || $profile->email || $profile->website || $profile->address)
          <dl class="mx-kv">
            @if ($profile->phone)<dt>{{ __('Téléphone') }}</dt><dd><a href="tel:{{ preg_replace('/\s+/', '', $profile->phone) }}">{{ $profile->phone }}</a></dd>@endif
            @if ($profile->email)<dt>{{ __('E-mail') }}</dt><dd><a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></dd>@endif
            @if ($profile->website)<dt>{{ __('Site web') }}</dt><dd><a href="{{ $profile->website }}" target="_blank" rel="noopener nofollow">{{ preg_replace('#^https?://#', '', $profile->website) }}</a></dd>@endif
            @if ($profile->address)<dt>{{ __('Adresse') }}</dt><dd>{{ $profile->address }}</dd>@endif
          </dl>
        @endif
        @if ($isPage)
          @if (! ($profile->phone || $profile->email || $profile->website || $profile->address))<p class="mx-small mx-muted">{{ __('Cette page n’a pas encore indiqué de coordonnées.') }}</p>@endif
          <p class="mx-xs mx-muted">{{ __('Page créée par un membre du réseau : utilisez les coordonnées ci-dessus, ou commentez ses publications.') }}</p>
        @elseif ($viewer)
        <form method="POST" action="{{ route('social.messages.start', $mutual->slug) }}" class="mx-stack">
          @csrf
          <p class="mx-small mx-muted">{{ __('Votre message est privé : seule :name le lit, et sa réponse arrive dans vos', ['name' => $mutual->name]) }} <a href="{{ route('social.messages') }}">{{ __('Messages') }}</a>.</p>
          <div class="mx-field"><label class="mx-label" for="pm-subject">{{ __('Objet') }}</label><input class="mx-input" id="pm-subject" name="subject" required maxlength="180" value="{{ old('subject') }}" placeholder="{{ __('Ex. : Question sur les garanties') }}"></div>
          <div class="mx-field"><label class="mx-label" for="pm-body">{{ __('Message') }}</label><textarea class="mx-textarea" id="pm-body" name="body" required minlength="5" maxlength="3000">{{ old('body') }}</textarea>
            <p class="mx-help">{{ __('N\'indiquez aucune information médicale.') }}</p>@error('body')<p class="mx-error">{{ $message }}</p>@enderror</div>
          <div class="mx-row mx-row--wrap"><button class="mx-btn mx-btn--primary"><x-mx.icon name="send" :size="16"/> {{ __('Envoyer le message') }}</button>
            @if (! $profile->is_demo)<a class="mx-btn mx-btn--ghost" href="{{ route('social.adhesion.create', $mutual->slug) }}">{{ __('Demander l’adhésion') }}</a>@endif</div>
        </form>
        @else
        <form method="POST" action="{{ route('social.contact', $mutual->slug) }}" class="mx-stack">
          @csrf
          @unless ($viewer)
            <div class="mx-field"><label class="mx-label" for="ct-name">{{ __('Votre nom') }}</label><input class="mx-input" id="ct-name" name="name" value="{{ old('name') }}" required maxlength="180">@error('name')<p class="mx-error">{{ $message }}</p>@enderror</div>
          @endunless
          <div class="mx-grid-2">
            <div class="mx-field"><label class="mx-label" for="ct-email">{{ __('E-mail') }}</label><input class="mx-input" id="ct-email" type="email" name="email" value="{{ old('email', $viewer?->email) }}" maxlength="180">@error('email')<p class="mx-error">{{ $message }}</p>@enderror</div>
            <div class="mx-field"><label class="mx-label" for="ct-phone">{{ __('Téléphone') }}</label><input class="mx-input" id="ct-phone" name="phone" value="{{ old('phone', $viewer?->phone) }}" maxlength="40">@error('phone')<p class="mx-error">{{ $message }}</p>@enderror</div>
          </div>
          <div class="mx-field"><label class="mx-label" for="ct-subject">{{ __('Objet') }}</label>
            <select class="mx-select" id="ct-subject" name="subject">
              @foreach (\App\Models\Social\ContactRequest::SUBJECTS as $k => $v)<option value="{{ $k }}" @selected(old('subject', request('sujet')) === $k)>{{ __($v) }}</option>@endforeach
            </select></div>
          <div class="mx-field"><label class="mx-label" for="ct-msg">{{ __('Message') }}</label>
            <textarea class="mx-textarea" id="ct-msg" name="message" required minlength="10" maxlength="2000">{{ old('message') }}</textarea>
            <p class="mx-help">{{ __('N\'indiquez aucune information médicale (maladie, traitement, résultats d\'examens).') }}</p>
            @error('message')<p class="mx-error">{{ $message }}</p>@enderror</div>
          <label class="mx-check"><input type="checkbox" name="consent" value="1" required> <span>{{ __('J\'accepte que mes coordonnées soient transmises à :name pour qu\'elle me réponde.', ['name' => $mutual->name]) }}</span></label>
          @error('consent')<p class="mx-error">{{ $message }}</p>@enderror
          <div><button class="mx-btn mx-btn--primary"><x-mx.icon name="send" :size="16"/> {{ __('Envoyer') }}</button></div>
          <p class="mx-xs mx-muted"><a href="{{ route('social.login') }}">{{ __('Connectez-vous') }}</a> {{ __('pour échanger par messagerie privée ou demander l’adhésion en ligne.') }}</p>
        </form>
        @endif
      </section>
  @else
      @if ($tab === 'publications' && ($canPublish ?? false))
        @include('social.partials.composer', ['composerAs' => $mutual->slug, 'composerPage' => $mutual])
      @endif
      @if ($tab === 'publications')
        <div class="mx-chips">
          <a href="{{ route('social.mutual', $mutual->slug) }}" @class(['mx-chip', 'is-active' => ! request('type')])>{{ __('Tout') }}</a>
          @foreach (['annonce', 'campagne', 'offre', 'document'] as $t)
            <a href="{{ route('social.mutual', [$mutual->slug, 'type' => $t]) }}" @class(['mx-chip', 'is-active' => request('type') === $t])>{{ __(\App\Models\Social\Post::TYPES[$t]) }}</a>
          @endforeach
        </div>
      @endif
      @if ($posts->isEmpty())
        @include('social.partials.empty', ['icon' => $tab === 'evenements' ? 'calendar' : 'list', 'title' => __('Rien pour le moment'), 'text' => __(':name n’a encore rien publié dans cette rubrique.', ['name' => $mutual->name])])
      @else
        <div class="mx-stack">@include('social.partials.feed')</div>
      @endif
  @endif

  <x-slot:right>
    <section class="mx-card mx-card__pad mx-stack" style="gap:8px">
      <h2 class="mx-card__title">{{ __('En bref') }}</h2>
      <p class="mx-small">{{ \Illuminate\Support\Str::limit($profile->description ?: ($profile->tagline ?: __('Présentation à venir.')), 220) }}</p>
      @if ($profile->coverage_zone)<p class="mx-small"><x-mx.icon name="pin" :size="14"/> {{ $profile->coverage_zone }}</p>@endif
      @if ($profile->phone)<p class="mx-small"><x-mx.icon name="phone" :size="14"/> {{ $profile->phone }}</p>@endif
      @if ($profile->website)<p class="mx-small"><x-mx.icon name="globe" :size="14"/> <a href="{{ $profile->website }}" target="_blank" rel="noopener nofollow">{{ preg_replace('#^https?://#', '', $profile->website) }}</a></p>@endif
    </section>
    @php $mGroups = \App\Models\Social\Group::where('mutual_id', $mutual->id)->where('status', 'active')->orderByDesc('members_count')->limit(5)->get(); @endphp
    @if ($mGroups->isNotEmpty())
      <section class="mx-card">
        <div class="mx-card__head"><h2 class="mx-card__title">{{ __('Groupes animés') }}</h2></div>
        <div class="mx-mini">@foreach ($mGroups as $g)<a class="mx-mini__item" href="{{ route('social.group', $g) }}" style="color:inherit"><span class="mx-avatar mx-avatar--sm" style="background:var(--mx-blue-soft);color:var(--mx-blue)"><x-mx.icon name="users" :size="16"/></span><span class="mx-grow"><b class="mx-truncate">{{ $g->name }}</b><span class="mx-xs mx-muted">{{ $g->isPrivate() ? __('Privé') : __('Public') }} · {{ __(':count membre(s)', ['count' => $g->members_count]) }}</span></span></a>@endforeach</div>
      </section>
    @endif
    @include('social.partials.sidebar')
  </x-slot:right>
</x-layouts.social>
