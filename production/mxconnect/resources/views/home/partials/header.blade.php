@php $current = $current ?? 'accueil'; $home = route('home'); @endphp
<header class="h-header" id="haut">
  <div class="h-wrap h-header__in">
    <a class="h-logo" href="{{ $home }}" aria-label="{{ __('MX-CONNECT — accueil') }}">
      <img src="/brand/mx-mark-128.webp" alt="" width="58" height="58">
      <span><span class="h-logo__name">M<b>X</b>-CONNECT</span><span class="h-logo__tag">{{ __('CONNECTER • COLLABORER • RÉUSSIR') }}</span></span>
    </a>
    <nav class="h-nav" aria-label="{{ __('Navigation principale') }}" id="h-nav">
      <a href="{{ $home }}" @class(['is-active' => $current === 'accueil'])>{{ __('Accueil') }}</a>
      <a href="{{ $home }}#apropos">{{ __('À propos') }}</a>
      <a href="{{ $home }}#fonctionnalites">{{ __('Fonctionnalités') }}</a>
      <details class="h-drop">
        <summary>{{ __('Solutions') }}</summary>
        <div class="h-drop__menu">
          <a href="{{ $home }}#solutions">{{ __('Mutuelles de santé') }}<small>{{ __('Gestion complète, de l’adhésion aux prestations') }}</small></a>
          <a href="{{ $home }}#solutions">{{ __('Réseaux et faîtières') }}<small>{{ __('Consolidation, facturation, supervision') }}</small></a>
          <a href="{{ $home }}#solutions">{{ __('Adhérents') }}<small>{{ __('Espace adhérent, carte digitale, réseau social') }}</small></a>
        </div>
      </details>
      <a href="{{ $home }}#tarifs">{{ __('Tarifs') }}</a>
      <a href="{{ route('social.home') }}">{{ __('Actualités') }}</a>
      <a href="{{ route('appcenter.index') }}">{{ __('Applications') }}</a>
      <a href="{{ $home }}#contact">{{ __('Contact') }}</a>
      <div class="h-mobile-only" style="flex-direction:column">
        <a class="h-btn h-btn--ghost" href="{{ route('home.login') }}">{{ __('Se connecter') }}</a>
        <a class="h-btn h-btn--grad" href="{{ $home }}#contact">{{ __('Demander une démo') }}</a>
      </div>
    </nav>
    <div class="h-actions">
      <a class="h-login" href="{{ route('home.login') }}">{{ __('Se connecter') }}</a>
      <a class="h-btn h-btn--grad" href="{{ $home }}#contact">{{ __('Demander une démo') }}</a>
    </div>
    <button class="h-burger" type="button" aria-label="{{ __('Ouvrir le menu') }}" aria-controls="h-nav" aria-expanded="false"><span></span></button>
  </div>
</header>
