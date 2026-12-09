@php
  $arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
  $fmt = fn ($n) => number_format($n, 0, ',', ' ');
  $realStats = array_filter([
      ['building', $stats['mutuals'], $stats['mutuals'] > 1 ? __('Mutuelles sur la plateforme') : __('Mutuelle sur la plateforme')],
      ['globe', $stats['countries'], $stats['countries'] > 1 ? __('Pays') : __('Pays')],
      ['users', $stats['accounts'], __('Membres inscrits au réseau')],
      ['megaphone', $stats['posts'], __('Publications partagées')],
  ], fn ($s) => $s[1] > 0);
  $modules = [
      ['user', 'g', __('Gestion des adhérents'), __('Inscription, profils, dépendants et historique')],
      ['chart', 'b', __('Cotisations & paiements'), __('Suivi, relances et reçus en temps réel')],
      ['heart-pulse', 'g', __('Prestations de santé'), __('Demandes, plafonds et prise en charge')],
      ['activity', 'b', __('Analyses & rapports'), __('Tableaux de bord, solvabilité et indicateurs clés')],
      ['megaphone', 'g', __('Communication'), __('Réseau social, annonces et messagerie intégrée')],
      ['shield', 'b', __('Sécurité avancée'), __('Rôles, double authentification et journal d’audit')],
  ];
@endphp
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('MX-CONNECT — La plateforme digitale des mutuelles de santé') }}</title>
  <meta name="description" content="MX-CONNECT : gestion des adhérents, cotisations, prestations, réseau social et adhésion en ligne pour les mutuelles de santé. Connecter aujourd’hui pour protéger demain.">
  <meta property="og:title" content="MX-CONNECT — Connecter aujourd’hui pour protéger demain">
  <meta property="og:image" content="{{ url('/brand/mx-logo-full.webp') }}">
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'accueil'])

  <main id="contenu">
    {{-- ============ HÉROS ============ --}}
    <section class="h-hero">
      <div class="h-wrap h-hero__grid">
        <div>
          <span class="h-pill"><x-mx.icon name="shield" :size="16"/> {{ __('La plateforme de référence des mutuelles') }}</span>
          <h1>{{ __('Connecter aujourd’hui') }}<br>{{ __('pour') }} <em>{{ __('protéger') }}</em> {{ __('demain') }}</h1>
          <p class="h-lead">{{ __('MX-CONNECT est la plateforme digitale tout-en-un qui permet aux mutuelles de santé, réseaux et partenaires de collaborer efficacement, gérer en toute sécurité et offrir le meilleur à leurs membres.') }}</p>
          <div class="h-cta">
            <a class="h-btn h-btn--grad" href="#fonctionnalites">{{ __('Découvrir la plateforme') }} {!! $arrow !!}</a>
            <a class="h-btn h-btn--ghost" href="{{ route('social.home') }}">{{ __('Voir le réseau social') }} <x-mx.icon name="users" :size="18"/></a>
            <a class="h-btn h-btn--ghost" href="{{ route('appcenter.index') }}">{{ __('Installer nos applications') }} <x-mx.icon name="download" :size="18"/></a>
          </div>
          <div class="h-trust">
            <div class="h-trust__item"><span class="h-trust__ico"><x-mx.icon name="shield" :size="18"/></span><span><b>{{ __('Sécurisé') }}</b>{{ __('Rôles, 2FA et audit') }}</span></div>
            <div class="h-trust__item"><span class="h-trust__ico"><x-mx.icon name="building" :size="18"/></span><span><b>{{ __('Données isolées') }}</b>{{ __('Une base par mutuelle') }}</span></div>
            <div class="h-trust__item"><span class="h-trust__ico"><x-mx.icon name="heart-pulse" :size="18"/></span><span><b>{{ __('Accompagnement') }}</b>{{ __('Paramétrage et formation') }}</span></div>
          </div>
        </div>

        <div class="h-visual" aria-label="{{ __('Aperçu de la plateforme (illustration)') }}">
          <img class="h-visual__photo" src="/brand/hero-equipe.webp" alt="{{ __('Deux professionnels de santé consultent la plateforme sur une tablette') }}" width="1244" height="1140">

          <div class="h-card" style="top:70px">
            <span class="h-card__tag">{{ __('Exemple') }}</span>
            <small>{{ __('Membres actifs') }}</small><strong>24 560</strong>
            <div class="h-card__up">↑ 18,6 % <span style="color:#98A2B3;font-weight:500">{{ __('vs mois dernier') }}</span></div>
            <svg viewBox="0 0 120 34" aria-hidden="true"><defs><linearGradient id="spk" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#4F992F" stop-opacity=".25"/><stop offset="1" stop-color="#4F992F" stop-opacity="0"/></linearGradient></defs><path d="M2 30 L20 24 L34 27 L50 16 L64 20 L80 13 L96 17 L118 3 L118 34 L2 34Z" fill="url(#spk)"/><path d="M2 30 L20 24 L34 27 L50 16 L64 20 L80 13 L96 17 L118 3" stroke="#4F992F" stroke-width="2" fill="none"/></svg>
          </div>
          <div class="h-card h-card--dark" style="top:240px;right:-6px">
            <span class="h-card__tag">{{ __('Exemple') }}</span>
            <small>{{ __('Cotisations ce mois') }}</small><strong style="font-size:22px">125 780 500 <span style="font-size:11px">FCFA</span></strong>
            <svg viewBox="0 0 120 40" aria-hidden="true">@foreach ([14,22,10,28,18,30,24,34,20,26,38,30,36] as $i => $v)<rect x="{{ $i * 9 + 1 }}" y="{{ 40 - $v }}" width="5" height="{{ $v }}" rx="1.5" fill="{{ $i % 3 === 1 ? '#4F992F' : '#2D8CFF' }}"/>@endforeach</svg>
          </div>
          <div class="h-card h-card--3" style="top:408px;right:22px">
            <span class="h-card__tag">{{ __('Exemple') }}</span>
            <small>{{ __('Demandes traitées') }}</small><strong>98,7 %</strong>
            <div class="h-bar"><span></span></div>
          </div>
          <p class="h-visual__note">{{ __('Illustration : chiffres d’exemple, non représentatifs.') }}</p>
        </div>
      </div>

      <div class="h-wrap h-modules" style="margin-top:28px">
        <div class="h-modules__box" id="modules">
          @foreach ($modules as [$ico, $c, $t, $d])
            <div class="h-mod"><span class="h-mod__ico h-mod__ico--{{ $c }}"><x-mx.icon :name="$ico" :size="22"/></span><div><b>{{ $t }}</b><span>{{ $d }}</span></div></div>
          @endforeach
        </div>
      </div>
    </section>

    {{-- ============ COMMUNAUTÉ (chiffres réels) ============ --}}
    <section class="h-band" aria-labelledby="h-band-title">
      <div class="h-wrap">
        <div class="h-band__grid">
          <div class="h-band__intro">
            <span class="h-round"><x-mx.icon name="users" :size="34"/></span>
            <div><h2 id="h-band-title">{{ __('Rejoignez une communauté qui grandit chaque jour') }}</h2>
              <p>{{ __('MX-CONNECT accompagne les mutuelles dans leur transformation digitale pour un impact durable.') }}</p></div>
          </div>
          @forelse ($realStats as [$ico, $n, $label])
            <div class="h-stat"><span class="h-round"><x-mx.icon :name="$ico" :size="24"/></span><div><strong>{{ $fmt($n) }}</strong><span>{{ $label }}</span></div></div>
          @empty
            <div class="h-stat" style="grid-column:span 4"><div><strong style="font-size:22px">{{ __('Le réseau démarre') }}</strong><span>{{ __('Les premières mutuelles rejoignent la plateforme : soyez parmi elles.') }}</span></div></div>
          @endforelse
        </div>
        @if ($realStats)<p class="h-band__note">{{ __('Chiffres réels, calculés à partir de la plateforme (hors données de démonstration).') }}</p>@endif
      </div>
    </section>

    {{-- ============ À PROPOS ============ --}}
    <section class="h-section" id="apropos">
      <div class="h-wrap h-about">
        <div>
          <span class="h-eyebrow">{{ __('À propos') }}</span>
          <h2 class="h-title">{{ __('Une plateforme pensée pour les mutuelles de santé africaines') }}</h2>
          <p class="h-sub">{{ __('MX-CONNECT réunit sur un même socle la gestion quotidienne de chaque mutuelle, le pilotage du réseau et un espace numérique pour les adhérents. Chaque mutuelle dispose de sa propre base de données : ses informations restent séparées de celles des autres.') }}</p>
          <div class="h-grid-3" style="grid-template-columns:1fr 1fr;margin-top:30px">
            <div class="h-feature" style="padding:20px"><b style="color:#0B1A3A">{{ __('Multi-pays, multi-devises') }}</b><p>{{ __('Pays, devises (FCFA par défaut) et langues paramétrables par le réseau.') }}</p></div>
            <div class="h-feature" style="padding:20px"><b style="color:#0B1A3A">{{ __('Accessible partout') }}</b><p>{{ __('Navigateur, téléphone et application installable pour les adhérents.') }}</p></div>
          </div>
        </div>
        <div class="h-about__panel">
          <img src="/brand/mx-mark-128.webp" alt="">
          <p><b>{{ __('Notre mission :') }}</b> {{ __('simplifier la gestion des mutuelles pour qu’elles se consacrent à l’essentiel — protéger la santé de leurs membres.') }}</p>
          <p><b>{{ __('Notre approche :') }}</b> {{ __('des outils fiables, des données protégées, et un réseau qui permet aux mutuelles de partager leurs actions de prévention avec la population.') }}</p>
        </div>
      </div>
    </section>

    {{-- ============ FONCTIONNALITÉS ============ --}}
    <section class="h-section h-section--alt" id="fonctionnalites">
      <div class="h-wrap">
        <div class="h-center"><span class="h-eyebrow">{{ __('Fonctionnalités') }}</span>
          <h2 class="h-title">{{ __('Tout ce dont une mutuelle a besoin, au même endroit') }}</h2>
          <p class="h-sub">{{ __('Des modules connectés entre eux, du premier contact avec un adhérent jusqu’au rapport annuel.') }}</p></div>
        <div class="h-grid-3">
          @foreach ([
            ['user', 'g', __('Adhérents & souscriptions'), __('Fiches adhérents, ayants droit, import en masse et contrôle des doublons.'), ['Double validation (saisie / contrôle)', __('Carte d’adhérent digitale'), __('Adhésion en ligne depuis le réseau')]],
            ['chart', 'b', __('Cotisations & paiements'), 'Échéanciers, relances automatiques et rapprochement des paiements.', ['Paiement mobile (selon prestataire)', __('Reçus et historique'), __('Suivi des impayés')]],
            ['shield', 'g', __('Prestations & garanties'), __('Garanties versionnées, plafonds, actes et médicaments de référence.'), ['Prise en charge et remboursements', __('Détection d’anomalies'), __('Réclamations et délais')]],
            ['activity', 'b', __('Pilotage & conformité'), 'Comptabilité, trésorerie, solvabilité et cartographie des risques.', ['Tableaux de bord', __('Qualité des données'), __('Journal d’audit complet')]],
            ['megaphone', 'g', __('Réseau social des mutuelles'), __('Page publique, publications, événements, groupes et messagerie.'), ['Campagnes de prévention', __('Abonnés et communauté'), __('Modération intégrée')]],
            ['globe', 'b', __('Réseau & consolidation'), __('Vue d’ensemble pour les faîtières : consolidation, facturation, santé des bases.'), ['Agrément des mutuelles', __('Sauvegardes et plan de reprise'), __('Comparateur public des offres')]],
          ] as [$ico, $c, $t, $d, $items])
            <div class="h-feature">
              <span class="h-mod__ico h-mod__ico--{{ $c }}"><x-mx.icon :name="$ico" :size="22"/></span>
              <h3>{{ $t }}</h3><p>{{ $d }}</p>
              <ul>@foreach ($items as $i)<li>{{ $i }}</li>@endforeach</ul>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    {{-- ============ SOLUTIONS ============ --}}
    <section class="h-section" id="solutions">
      <div class="h-wrap">
        <div class="h-center"><span class="h-eyebrow">{{ __('Solutions') }}</span><h2 class="h-title">{{ __('Une solution pour chaque acteur') }}</h2></div>
        <div class="h-grid-3">
          <div class="h-feature"><span class="h-mod__ico h-mod__ico--g"><x-mx.icon name="building" :size="22"/></span><h3>{{ __('Mutuelles de santé') }}</h3><p>{{ __('Un espace de gestion sécurisé à votre adresse (ex.') }} <em>{{ __('votre-mutuelle.:value', ['value' => config('mxconnect.tenant_base_domain')]) }}</em>{{ __('), avec des rôles adaptés à chaque agent.') }}</p><ul><li>{{ __('Agents, contrôleurs, trésoriers, community manager') }}</li><li>{{ __('Adhésions reçues en ligne') }}</li><li>{{ __('Alertes et messagerie') }}</li></ul></div>
          <div class="h-feature"><span class="h-mod__ico h-mod__ico--b"><x-mx.icon name="globe" :size="22"/></span><h3>{{ __('Réseaux & faîtières') }}</h3><p>{{ __('Supervisez les mutuelles du réseau, agréez les nouvelles et consolidez les indicateurs.') }}</p><ul><li>{{ __('Consolidation multi-mutuelles') }}</li><li>{{ __('Facturation des abonnements') }}</li><li>{{ __('Modération du réseau social') }}</li></ul></div>
          <div class="h-feature"><span class="h-mod__ico h-mod__ico--g"><x-mx.icon name="users" :size="22"/></span><h3>{{ __('Adhérents & population') }}</h3><p>{{ __('Suivez les mutuelles, découvrez leurs actions de prévention et demandez votre adhésion en ligne.') }}</p><ul><li>{{ __('Espace adhérent et carte digitale') }}</li><li>{{ __('Réseau social et groupes') }}</li><li>{{ __('Notifications par e-mail') }}</li></ul></div>
        </div>
        <div class="h-grid-4 h-steps" style="margin-top:56px">
          <div class="h-step"><h3>{{ __('Demande de démo') }}</h3><p>{{ __('Présentation de la plateforme adaptée à votre organisation.') }}</p></div>
          <div class="h-step"><h3>{{ __('Paramétrage') }}</h3><p>{{ __('Garanties, cotisations, antennes, rôles et page publique.') }}</p></div>
          <div class="h-step"><h3>{{ __('Import des adhérents') }}</h3><p>{{ __('Reprise de vos fichiers existants, avec contrôle des doublons.') }}</p></div>
          <div class="h-step"><h3>{{ __('Mise en service') }}</h3><p>{{ __('Formation des équipes et accompagnement au démarrage.') }}</p></div>
        </div>
      </div>
    </section>

    {{-- ============ TARIFS ============ --}}
    <section class="h-section h-section--alt" id="tarifs">
      <div class="h-wrap">
        <div class="h-center"><span class="h-eyebrow">{{ __('Tarifs') }}</span><h2 class="h-title">{{ __('Un abonnement adapté à la taille de votre mutuelle') }}</h2></div>
        @if ($plans->isNotEmpty())
          <div class="h-grid-3">
            @foreach ($plans as $plan)
              <div class="h-plan">
                <h3 style="font-size:20px;color:#0B1A3A">{{ $plan->name }}</h3>
                <div class="h-plan__price">{{ $plan->currency ? $plan->currency->format($plan->price_minor) : $fmt($plan->price_minor) }} <small>/ {{ $plan->interval === 'annual' ? 'an' : 'mois' }}</small></div>
                @if ($plan->max_members)<p class="h-sub" style="font-size:14px">{{ __('Jusqu’à :amount adhérents', ['amount' => $fmt($plan->max_members)]) }}</p>@endif
                <ul style="margin:16px 0 22px;padding:0;list-style:none">@foreach ((array) $plan->features as $f)<li style="margin-top:8px;font-size:14px">✓ {{ is_array($f) ? implode(' ', $f) : $f }}</li>@endforeach</ul>
                <a class="h-btn h-btn--grad" href="#contact">{{ __('Choisir cette offre') }}</a>
              </div>
            @endforeach
          </div>
        @endif
        <div class="h-quote">
          <div><h3>{{ $plans->isEmpty() ? __('Tarification sur devis') : __('Besoin d’une offre sur mesure ?') }}</h3>
            <p class="h-sub" style="margin-top:8px">{{ __('Le tarif dépend du nombre d’adhérents et des modules activés. Demandez une démonstration : nous vous adressons une proposition détaillée.') }}</p></div>
          <a class="h-btn h-btn--grad" href="#contact">{{ __('Demander un devis') }} {!! $arrow !!}</a>
        </div>
      </div>
    </section>

    {{-- ============ ACTUALITÉS (réelles) ============ --}}
    @if ($latest->isNotEmpty())
    <section class="h-section" id="actualites">
      <div class="h-wrap">
        <div style="display:flex;justify-content:space-between;align-items:end;gap:20px;flex-wrap:wrap">
          <div><span class="h-eyebrow">{{ __('Actualités') }}</span><h2 class="h-title">{{ __('Les dernières nouvelles du réseau') }}</h2></div>
          <a class="h-btn h-btn--ghost" href="{{ route('social.home') }}">{{ __('Toutes les actualités') }} {!! $arrow !!}</a>
        </div>
        <div class="h-grid-3">
          @foreach ($latest as $p)
            @php $img = $p->media->first()?->thumbUrl() ?? $p->mutual?->profile?->coverUrl(); @endphp
            <a class="h-news" href="{{ route('social.post', $p) }}">
              <div class="h-news__img" @if($img) style="background-image:url('{{ $img }}')" @endif></div>
              <div class="h-news__body">
                <div class="h-news__meta">{{ $p->authorName() }} · {{ $p->typeLabel() }} · {{ $p->published_at?->translatedFormat('j F Y') }}@if($p->is_demo || $p->mutual?->profile?->is_demo) · <b style="color:#B54708">{{ __('Démo') }}</b>@endif</div>
                <p>{{ \Illuminate\Support\Str::limit($p->body, 150) }}</p>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    {{-- ============ CONTACT / DÉMO ============ --}}
    <section class="h-section h-section--alt" id="contact">
      <div class="h-wrap h-contact">
        <div>
          <span class="h-eyebrow">{{ __('Contact') }}</span>
          <h2 class="h-title">{{ __('Demandez une démonstration') }}</h2>
          <p class="h-sub">{{ __('Mutuelle, réseau de mutuelles ou partenaire : décrivez-nous votre besoin, nous vous recontactons pour organiser une présentation.') }}</p>
          <div class="h-contact__list">
            <div><span class="h-round"><x-mx.icon name="calendar" :size="20"/></span><span>{{ __('Démonstration en ligne ou sur site') }}</span></div>
            <div><span class="h-round"><x-mx.icon name="settings" :size="20"/></span><span>{{ __('Paramétrage selon vos garanties et vos procédures') }}</span></div>
            <div><span class="h-round"><x-mx.icon name="users" :size="20"/></span><span>{{ __('Formation des équipes et accompagnement') }}</span></div>
          </div>
        </div>
        <div class="h-form">
          @if (session('demo_ok'))
            <p class="h-ok" role="status">{{ session('demo_ok') }}</p>
          @else
          <form method="POST" action="{{ route('home.demo') }}">
            @csrf
            <div class="h-row">
              <div><label for="d-name">{{ __('Nom et prénom') }}</label><input id="d-name" name="name" value="{{ old('name') }}" required maxlength="180" autocomplete="name">@error('name')<p class="h-err">{{ $message }}</p>@enderror</div>
              <div><label for="d-org">{{ __('Organisation') }}</label><input id="d-org" name="organisation" value="{{ old('organisation') }}" required maxlength="180" autocomplete="organization">@error('organisation')<p class="h-err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="h-row">
              <div><label for="d-email">{{ __('E-mail professionnel') }}</label><input id="d-email" type="email" name="email" value="{{ old('email') }}" required maxlength="180" autocomplete="email">@error('email')<p class="h-err">{{ $message }}</p>@enderror</div>
              <div><label for="d-phone">{{ __('Téléphone') }}</label><input id="d-phone" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></div>
            </div>
            <div class="h-row">
              <div><label for="d-role">{{ __('Fonction') }}</label><input id="d-role" name="role" value="{{ old('role') }}" maxlength="120" placeholder="{{ __('Ex. : Président, gestionnaire') }}"></div>
              <div><label for="d-country">{{ __('Pays') }}</label><input id="d-country" name="country" value="{{ old('country') }}" maxlength="120" autocomplete="country-name"></div>
            </div>
            <label for="d-range">{{ __('Nombre d’adhérents') }}</label>
            <select id="d-range" name="members_range"><option value="">—</option>@foreach ($ranges as $k => $v)<option value="{{ $k }}" @selected(old('members_range') === $k)>{{ $v }}</option>@endforeach</select>
            <label for="d-msg">{{ __('Votre besoin (facultatif)') }}</label>
            <textarea id="d-msg" name="message" maxlength="2000">{{ old('message') }}</textarea>
            <div class="h-hp" aria-hidden="true"><label for="d-web">{{ __('Ne pas remplir') }}</label><input id="d-web" name="website" tabindex="-1" autocomplete="off"></div>
            <label class="h-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('J’accepte d’être recontacté(e) par l’équipe MX-CONNECT au sujet de cette demande.') }}</span></label>
            @error('consent')<p class="h-err">{{ $message }}</p>@enderror
            <button class="h-btn h-btn--grad" style="margin-top:20px;width:100%">{{ __('Envoyer ma demande') }} {!! $arrow !!}</button>
          </form>
          @endif
        </div>
      </div>
    </section>
  </main>

  @include('home.partials.footer')
</body>
</html>
