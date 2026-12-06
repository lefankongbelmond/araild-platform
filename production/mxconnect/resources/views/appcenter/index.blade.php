@php
  /** App Center (2026-11-13) — page publique du domaine principal. */
  $v = config('mxconnect.asset_version');
  $mut = $apps['mutuelle'] ?? null; $soc = $apps['social'] ?? null; $pro = $apps['provider'] ?? null;
  $store = \App\Support\AndroidApp::storeUrl();
  $fmtDate = fn ($a) => $a?->released_on ? $a->released_on->translatedFormat('d F Y') : null;
  $cfg = [
      'social' => $soc ? ['app' => 'social', 'name' => $soc->name, 'endpoint' => route('appcenter.event'), 'startUrl' => '/app?source=pwa',
          'note' => $soc->guide_note, 'apk' => $apk['social'] ?? null, 'store' => $store, 'qr' => $qr['social'] ?? null] : null,
      'mutuelle' => $mut ? ['app' => 'mutuelle', 'name' => $mut->name, 'endpoint' => route('appcenter.event'), 'note' => $mut->guide_note,
          'apk' => $apk['mutuelle'] ?? null, 'store' => null, 'qr' => $qr['mutuelle'] ?? null] : null,
      // MX-CONNECT PRO (lot P6, 2026-12-15) : s'installe depuis /espace-prestataire/installer (manifeste propre).
      'provider' => $pro ? ['app' => 'provider', 'name' => $pro->name, 'endpoint' => route('appcenter.event'), 'note' => $pro->guide_note,
          'apk' => null, 'store' => null, 'qr' => $qr['provider'] ?? null, 'installUrl' => route('pro-app.install')] : null,
  ];
  $ico = [
      'pc' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
      'android' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.6 9.48l1.84-3.18a.38.38 0 0 0-.66-.38l-1.86 3.22A11.4 11.4 0 0 0 12 8.2c-1.77 0-3.4.37-4.92.94L5.22 5.92a.38.38 0 0 0-.66.38L6.4 9.48A10.8 10.8 0 0 0 1 18h22a10.8 10.8 0 0 0-5.4-8.52zM7 15.25a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5zm10 0a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5z"/></svg>',
  ];
@endphp
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!} data-app="social" data-app-install data-app-endpoint="{{ route('appcenter.event') }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ __('MX-CONNECT — App Center') }}</title>
  <meta name="description" content="Installez MX-CONNECT MUTUELLE et MX-CONNECT SOCIAL sur votre ordinateur ou votre téléphone Android.">
  <meta name="theme-color" content="#0B2559">
  <link rel="icon" href="/brand/favicon.png" type="image/png">
  <link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
  {{-- Le manifeste du réseau social : c'est l'application installable directement depuis cette page. --}}
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preload" href="/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/css/mx-apps.css?v={{ $v }}">
  @if (\App\Support\Locales::isRtl())<link rel="stylesheet" href="/css/mx-rtl.css?v={{ $v }}">@endif
</head>
<body class="ac">
<a class="ac-skip" href="#applications">{{ __('Aller aux applications') }}</a>

<header class="ac-head">
  <div class="ac-wrap ac-head__in">
    <a class="ac-logo" href="{{ route('appcenter.index') }}" aria-label="{{ __('MX-CONNECT App Center') }}">
      <img src="/brand/mx-mark-128.webp" alt="" width="40" height="40">
      <span>M<b>X</b>-CONNECT<small>{{ __('App Center') }}</small></span>
    </a>
    <button class="ac-burger" type="button" aria-label="{{ __('Ouvrir le menu') }}" aria-controls="ac-nav" aria-expanded="false"><span></span></button>
    <nav class="ac-nav" id="ac-nav" aria-label="{{ __('Navigation principale') }}">
      <a href="{{ route('home') }}">{{ __('Accueil') }}</a>
      <a href="#applications" class="is-active">{{ __('Nos applications') }}</a>
      <a href="#fonctionnalites">{{ __('Fonctionnalités') }}</a>
      <a href="#assistance">{{ __('Assistance') }}</a>
      <a class="ac-btn ac-btn--navy" href="{{ route('home.login') }}">{{ __('Connexion') }}</a>
    </nav>
  </div>
</header>

<main id="contenu">
  <section class="ac-hero">
    <div class="ac-wrap ac-hero__in">
      <span class="ac-kicker"><i></i> {{ __('MX-CONNECT · App Center') }}</span>
      <h1>{{ __('BIENVENUE DANS') }} <span>{{ __('L’ÉCOSYSTÈME MX-CONNECT') }}</span></h1>
      <p class="ac-hero__sub">{{ __('Toutes vos solutions numériques de gestion mutualiste et de connexion sociale dans un seul écosystème.') }}</p>
      <p class="ac-hero__txt">{{ __('Découvrez nos applications et installez-les directement sur votre ordinateur ou votre smartphone Android pour profiter pleinement de l’expérience MX-CONNECT.') }}</p>
      <div class="ac-envbar" aria-live="polite">
        <span class="ac-chip" id="ac-env-os">{!! $ico['pc'] !!} {{ __('Détection de votre appareil…') }}</span>
        <span class="ac-chip" id="ac-env-br" hidden></span>
      </div>
    </div>
  </section>

  <div class="ac-wrap">
    <section class="ac-apps" id="applications" aria-label="{{ __('Nos applications') }}">
      @foreach (['mutuelle' => $mut, 'social' => $soc, 'provider' => $pro] as $key => $app)
        @continue(! $app)
        <article class="ac-card ac-card--{{ $key }} @if (! $app->enabled) is-off @endif" id="{{ $key }}" data-app-card="{{ $key }}">
          <div class="ac-card__visual" aria-hidden="true">
            @if ($key === 'mutuelle')
              <span class="ac-float ac-float--a"><b style="background:#2E9E4F">✓</b> {{ __('Droits vérifiés') }}</span>
              <span class="ac-float ac-float--b"><b style="background:#2F6FDB">≡</b> {{ __('Comptes SYSCOHADA') }}</span>
              <div class="ac-laptop"><div class="ac-laptop__screen"><img src="/brand/appcenter/mutuelle-ecran.jpg" alt="" width="960" height="600" loading="lazy"></div><div class="ac-laptop__base"></div></div>
            @elseif ($key === 'provider')
              <span class="ac-float ac-float--a"><b style="background:#2E9E4F">✓</b> {{ __('Droits vérifiés') }}</span>
              <span class="ac-float ac-float--b"><b style="background:#0F766E">≡</b> {{ __('Factures') }}</span>
              <div class="ac-laptop"><div class="ac-laptop__screen"><img src="/brand/appcenter/pro-ecran.jpg" alt="" width="960" height="600" loading="lazy"></div><div class="ac-laptop__base"></div></div>
            @else
              <span class="ac-float ac-float--a"><b style="background:#E07B24">♥</b> {{ __('Réactions') }}</span>
              <span class="ac-float ac-float--b"><b style="background:#2E9E4F">✉</b> {{ __('Messagerie') }}</span>
              <div class="ac-phone"><img src="/brand/appcenter/social-ecran.jpg" alt="" width="390" height="844" loading="lazy"></div>
            @endif
            <span class="ac-sample">{{ __('Aperçu · données fictives') }}</span>
          </div>
          <div class="ac-card__body">
            <div class="ac-card__top">
              <span class="ac-card__icon"><img src="{{ route('appcenter.icon', $key) }}" alt="" width="38" height="38"></span>
              <div>
                <h2>{{ $app->name }}</h2>
                @if ($app->tagline)<p class="ac-card__tag">{{ $app->tagline }}</p>@endif
              </div>
            </div>
            <p class="ac-card__desc">{{ $app->description }}</p>
            <ul class="ac-feats">
              @foreach ((array) $app->features as $f)<li>{{ $f }}</li>@endforeach
            </ul>
            <div class="ac-meta">
              @if ($app->enabled)<span class="ac-status" data-installed-label>{{ __('Disponible') }}</span>@else<span class="ac-status ac-status--off">{{ __('Bientôt disponible') }}</span>@endif
              <span>{{ __('Version') }} <b>{{ $app->version }}</b></span>
              @if ($fmtDate($app))<span>{{ __('Mise à jour le') }} <b>{{ $fmtDate($app) }}</b></span>@endif
              @if ($key === 'mutuelle')<span>{{ __('Réservée au personnel des mutuelles') }}</span>@endif
              @if ($key === 'provider')<span>{{ __('Réservée aux établissements de soins conventionnés') }}</span>@endif
            </div>
            <div class="ac-actions">
              <button type="button" class="ac-btn ac-btn--blue" data-install="{{ $key }}" data-target="pc" @disabled(! $app->enabled)>{!! $ico['pc'] !!} {{ __('INSTALLER SUR PC') }}</button>
              <button type="button" class="ac-btn ac-btn--green" data-install="{{ $key }}" data-target="android" @disabled(! $app->enabled)>{!! $ico['android'] !!} {{ __('INSTALLER SUR ANDROID') }}</button>
            </div>
            <p class="ac-muted" style="margin:0">
              @if ($key === 'social')
                {{ __('Ou') }} <a href="{{ route('social.home') }}">{{ __('utiliser le réseau social dans le navigateur') }}</a>.
              @elseif ($key === 'provider')
                {{ __('Ou') }} <a href="{{ route('pro.login') }}">{{ __('se connecter à l’espace prestataire dans le navigateur') }}</a>.
              @else
                {{ __('Déjà installée ?') }} <a href="{{ route('home.login') }}">{{ __('Se connecter à ma mutuelle') }}</a>.
              @endif
            </p>
          </div>
        </article>
      @endforeach
    </section>

    <section class="ac-sec" id="fonctionnalites">
      <h2 class="ac-title">{{ __('Trois applications, un même écosystème') }}</h2>
      <p class="ac-lead">{{ __('Chaque application s’installe séparément, avec son propre nom, son icône et sa fenêtre. Vos données restent cloisonnées : chaque mutuelle n’accède qu’à ses propres données, et aucune donnée médicale ne circule sur le réseau social.') }}</p>
      <div class="ac-table-scroll">
        <table class="ac-compare">
          <thead><tr><th scope="col"></th><th scope="col">{{ $mut?->name ?? 'MX-CONNECT MUTUELLE' }}</th><th scope="col">{{ $soc?->name ?? 'MX-CONNECT SOCIAL' }}</th><th scope="col">{{ $pro?->name ?? 'MX-CONNECT PRO' }}</th></tr></thead>
          <tbody>
            <tr><td>{{ __('Pour qui') }}</td><td>{{ __('Le personnel des mutuelles de santé') }}</td><td>{{ __('Citoyens, membres, organisations, associations') }}</td><td>{{ __('Hôpitaux, cliniques, centres de santé, pharmacies, laboratoires') }}</td></tr>
            <tr><td>{{ __('Rôle') }}</td><td>{{ __('Gestion des mutuelles, adhérents, cotisations, prestations') }}</td><td>{{ __('Réseau social, publications et actualités') }}</td><td>{{ __('Droits des patients, soins, hospitalisations, factures') }}</td></tr>
            <tr><td>{{ __('Suivi') }}</td><td>{{ __('Rapports, états comptables, statistiques') }}</td><td>{{ __('Messagerie, groupes et communautés') }}</td><td>{{ __('Avis des mutuelles, paiements, messages sur les factures') }}</td></tr>
            <tr><td>{{ __('Sécurité') }}</td><td>{{ __('Double authentification, rôles séparés, contrôle à quatre yeux') }}</td><td>{{ __('Interactions et notifications maîtrisées, signalements') }}</td><td>{{ __('Double authentification, droits par personne dans l’établissement') }}</td></tr>
            <tr><td>{{ __('Adresse') }}</td><td>{{ __('Celle de votre mutuelle (votre-mutuelle.:value)', ['value' => config('mxconnect.tenant_base_domain')]) }}</td><td>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</td><td>{{ parse_url(config('app.url'), PHP_URL_HOST) }}/espace-prestataire</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="ac-sec" aria-labelledby="ac-how">
      <h2 class="ac-title" id="ac-how">{{ __('Comment ça marche') }}</h2>
      <p class="ac-lead">{{ __('Les applications MX-CONNECT sont des applications web installables : pas de fichier exécutable à télécharger, des mises à jour automatiques à chaque ouverture.') }}</p>
      <div class="ac-steps">
        <div class="ac-step"><span class="ac-step__n">1</span><h3>{{ __('Choisissez l’application') }}</h3><p>{{ __('MX-CONNECT MUTUELLE pour le personnel des mutuelles, MX-CONNECT PRO pour les établissements de soins, MX-CONNECT SOCIAL pour tous.') }}</p></div>
        <div class="ac-step"><span class="ac-step__n">2</span><h3>{{ __('Touchez « Installer »') }}</h3><p>{{ __('Votre navigateur ouvre sa fenêtre d’installation, ou un guide adapté à votre appareil s’affiche.') }}</p></div>
        <div class="ac-step"><span class="ac-step__n">3</span><h3>{{ __('Ouvrez-la comme une application') }}</h3><p>{{ __('Une icône apparaît sur le bureau, dans le menu Démarrer ou sur l’écran d’accueil.') }}</p></div>
      </div>
    </section>

    <section class="ac-sec" id="assistance">
      <div class="ac-help">
        <div>
          <h2>{{ __('Besoin d’aide pour installer ?') }}</h2>
          <p>{{ __('Notre équipe vous accompagne. Les applications fonctionnent avec Chrome et Edge sur ordinateur, Chrome et Samsung Internet sur Android, et Safari sur iPhone (ajout à l’écran d’accueil).') }}</p>
          <p class="ac-muted" style="color:#B8C8E6">{{ __('Firefox sur ordinateur ne permet pas l’installation : utilisez Chrome ou Edge.') }}</p>
        </div>
        <ul>
          <li><a href="{{ route('social.help') }}">{{ __('Centre d’aide') }}</a><span>{{ __('Questions fréquentes, signaler un problème') }}</span></li>
          <li><a href="mailto:contact@araild.com">contact@araild.com</a><span>{{ __('Réponse par e-mail') }}</span></li>
          <li><a href="tel:+237676460158">+237 676 460 158</a><span>{{ __('ARAILD · Yaoundé, Cameroun') }}</span></li>
        </ul>
      </div>
      <div class="ac-faq" style="margin-top:22px">
        <details><summary>{{ __('Est-ce un logiciel à télécharger ?') }}</summary><p>{{ __('Non. Ce sont des applications web installables (PWA) : le navigateur crée une application avec sa propre fenêtre et son icône. Aucun fichier .exe n’est téléchargé, et les mises à jour sont automatiques.') }}</p></details>
        <details><summary>{{ __('Pourquoi dois-je choisir ma mutuelle ?') }}</summary><p>{{ __('Chaque mutuelle dispose de sa propre adresse et de ses propres données. L’application MX-CONNECT MUTUELLE s’installe donc depuis l’adresse de votre mutuelle, et s’ouvre directement sur sa page de connexion.') }}</p></details>
        <details><summary>{{ __('Que deviennent mes données ?') }}</summary><p>{{ __('Rien n’est stocké sur l’appareil en dehors des fichiers d’affichage (styles, logo). Les statistiques d’installation sont anonymes : ni compte, ni adresse IP, ni donnée de santé.') }}</p></details>
        <details><summary>{{ __('Comment désinstaller ?') }}</summary><p>{{ __('Sur ordinateur, ouvrez l’application puis le menu ⋮ → « Désinstaller ». Sur Android, appui long sur l’icône → « Désinstaller ».') }}</p></details>
      </div>
    </section>
  </div>
</main>

<footer class="ac-foot">
  <div class="ac-wrap ac-foot__in">
    <span>{{ __('© :value MX-CONNECT · ARAILD — Action pour la Recherche et l’Appui aux Initiatives Locales de Développement', ['value' => date('Y')]) }}</span>
    <span><a href="{{ route('home') }}">{{ __('Présentation de la plateforme') }}</a> · <a href="{{ route('social.privacy') }}">{{ __('Confidentialité') }}</a> · <a href="{{ route('social.help') }}">{{ __('Aide') }}</a></span>
  </div>
</footer>

<template id="tpl-mutual">
  <p>{{ __('L’application s’installe depuis l’adresse de') }} <b>{{ __('votre') }}</b> {{ __('mutuelle. Indiquez son nom ou son identifiant (par exemple') }} <i>{{ __('mutueltest') }}</i>{{ __(', tiré de l’adresse') }} <i>{{ __('mutueltest.:value', ['value' => config('mxconnect.tenant_base_domain')]) }}</i>).</p>
  <form method="post" action="{{ route('appcenter.mutual') }}" class="ac-mutual-form">
    @csrf
    <input type="hidden" name="appareil" value="pc">
    <div class="ac-field">
      <label for="ac-mutuelle">{{ __('Votre mutuelle') }}</label>
      <input id="ac-mutuelle" name="mutuelle" list="ac-mutuelles" autocomplete="organization" required maxlength="120" value="{{ old('mutuelle') }}" placeholder="{{ __('Nom ou identifiant de la mutuelle') }}">
      @if ($mutuals->count() && $mutuals->count() <= 300)
        <datalist id="ac-mutuelles">@foreach ($mutuals as $m)<option value="{{ $m->name }}">@endforeach</datalist>
      @endif
    </div>
    @error('mutuelle')<p class="ac-error" role="alert">{{ $message }}</p>@enderror
    <button class="ac-btn ac-btn--green" type="submit" style="width:100%">{{ __('Continuer vers l’installation') }}</button>
    <p class="ac-muted">{{ __('Vous serez dirigé vers la page d’installation sécurisée de votre mutuelle.') }}</p>
  </form>
</template>

<script src="/js/mx-appcenter.js?v={{ $v }}"></script>
<script>
(function () {
  var M = window.MXApp, env = M.env, cfg = @json($cfg);
  M.registerWorker('/sw-social.js');

  // Menu mobile
  var burger = document.querySelector('.ac-burger'), nav = document.getElementById('ac-nav');
  burger.addEventListener('click', function () { var o = nav.classList.toggle('is-open'); burger.setAttribute('aria-expanded', o ? 'true' : 'false'); });
  nav.addEventListener('click', function (e) { if (e.target.closest('a')) { nav.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); } });

  // Appareil détecté
  var os = document.getElementById('ac-env-os'), br = document.getElementById('ac-env-br');
  os.lastChild.textContent = ' ' + M.labels.os[env.os];
  if (env.mobile) os.firstChild.outerHTML = @json($ico['android']);
  br.hidden = false; br.textContent = M.labels.browser[env.browser] + (env.chromium && !env.mobile ? ' · installation directe possible' : '');

  // Bouton conseillé selon l'appareil
  document.querySelectorAll('[data-install]').forEach(function (b) {
    if ((b.dataset.target === 'android' && env.os === 'android') || (b.dataset.target === 'pc' && !env.mobile)) b.classList.add('is-suggested');
  });

  // Réseau social déjà installé ?
  M.checkInstalled('social', function (yes) {
    var l = document.querySelector('#social [data-installed-label]'); if (yes && l) l.textContent = {{ \Illuminate\Support\Js::from(__('Installée sur cet appareil')) }};
  });

  function mutualForm(target) {
    var body = M.open({{ \Illuminate\Support\Js::from(__('Installer :name', ['name' => ''])) }}.replace(/\s*$/, ' ') + cfg.mutuelle.name, document.getElementById('tpl-mutual').innerHTML);
    body.querySelector('input[name=appareil]').value = target;
    var input = body.querySelector('#ac-mutuelle'); if (input) input.focus();
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-install]'); if (!b || b.disabled) return;
    var key = b.dataset.install, target = b.dataset.target, c = cfg[key]; if (!c) return;
    if (key === 'provider') {
      // MX-CONNECT PRO : installée depuis sa propre page (manifeste limité à /espace-prestataire).
      M.track(c.endpoint, 'provider', target === 'android' ? 'click_android' : 'click_pc');
      if ((target === 'android' && env.os !== 'android') || (target === 'pc' && env.mobile)) { M.guide(Object.assign({}, c, { target: target })); return; }
      location.href = c.installUrl + '?appareil=' + target; return;
    }
    if (key === 'mutuelle') {
      M.track(c.endpoint, 'mutuelle', target === 'android' ? 'click_android' : 'click_pc');
      if ((target === 'android' && env.os !== 'android') || (target === 'pc' && env.mobile)) {
        // Mauvais appareil : guide (QR code pour passer du PC au téléphone).
        var cc = Object.assign({}, c, { target: target }); M.guide(cc); return;
      }
      mutualForm(target); return;
    }
    M.install(Object.assign({}, c, { target: target }));
  });

  @if ($errors->has('mutuelle'))
    mutualForm(@json(old('appareil', 'pc')));
  @endif
  @if ($suggest)
    var card = document.getElementById(@json($suggest)); if (card) card.scrollIntoView({ block: 'start' });
  @endif
})();
</script>
</body>
</html>
