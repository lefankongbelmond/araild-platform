<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('Se connecter · MX-CONNECT') }}</title>
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'login'])
  <main class="h-section h-section--alt" id="contenu" style="min-height:70vh">
    <div class="h-wrap">
      <div class="h-center"><span class="h-eyebrow">{{ __('Se connecter') }}</span><h1 class="h-title">{{ __('Choisissez votre espace') }}</h1>
        <p class="h-sub">{{ __('Chaque profil dispose de son propre espace sécurisé.') }} <a href="{{ route('spaces.index') }}">{{ __('Déjà connecté ? Mes espaces') }}</a></p></div>
      <div class="h-login-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))">
        <div class="h-login-card">
          <span class="h-mod__ico h-mod__ico--g"><x-mx.icon name="users" :size="22"/></span>
          <h2>{{ __('Membre / grand public') }}</h2>
          <p>{{ __('Accédez au réseau social, suivez les mutuelles, vos demandes d’adhésion et vos messages.') }}</p>
          <a class="h-btn h-btn--grad" href="{{ route('social.login') }}">{{ __('Connexion membre') }}</a>
          <a href="{{ route('social.register') }}" style="text-align:center;font-size:14px">{{ __('Pas encore de compte ? Inscription') }}</a>
        </div>
        <div class="h-login-card">
          <span class="h-mod__ico h-mod__ico--b"><x-mx.icon name="building" :size="22"/></span>
          <h2>{{ __('Personnel d’une mutuelle') }}</h2>
          <p>{{ __('Saisissez l’identifiant de votre mutuelle (le début de son adresse, ex.') }} <em>{{ __('mutueltest') }}</em> {{ __('pour') }} <em>{{ __('mutueltest.:base', ['base' => $base]) }}</em>).</p>
          <form method="POST" action="{{ route('home.login.mutual') }}">
            @csrf
            <label class="mx-sr" for="l-mut">{{ __('Identifiant de la mutuelle') }}</label>
            <input id="l-mut" name="mutuelle" value="{{ old('mutuelle') }}" required maxlength="120" placeholder="{{ __('ex. mutueltest') }}" autocomplete="off">
            @error('mutuelle')<p class="h-err" style="color:var(--mx-danger);font-size:13px">{{ $message }}</p>@enderror
            <button class="h-btn h-btn--grad">{{ __('Aller à mon espace') }}</button>
          </form>
        </div>
        <div class="h-login-card">
          <span class="h-mod__ico h-mod__ico--g"><x-mx.icon name="building" :size="22"/></span>
          <h2>{{ __('Établissement de soins') }}</h2>
          <p>{{ __('Hôpitaux, centres de santé, pharmacies, laboratoires conventionnés : un seul compte pour vérifier les droits et suivre vos prises en charge dans toutes vos mutuelles.') }}</p>
          <a class="h-btn h-btn--grad" href="{{ route('pro.login') }}">{{ __('Espace prestataire') }}</a>
          <a href="{{ route('pro.register') }}" style="text-align:center;font-size:14px">{{ __('Inscrire mon établissement') }}</a>
        </div>
        <div class="h-login-card">
          <span class="h-mod__ico h-mod__ico--g"><x-mx.icon name="users" :size="22"/></span>
          <h2>{{ __('Fédération, entreprise ou partenaire') }}</h2>
          <p>{{ __('Fédérations de mutuelles, employeurs et partenaires commerciaux : accès ouvert par l’équipe MX-CONNECT, puis équipe gérée par votre administrateur (double authentification).') }}</p>
          <a class="h-btn h-btn--ghost" href="{{ route('org.login') }}">{{ __('Espace organisation') }}</a>
        </div>
        <div class="h-login-card">
          <span class="h-mod__ico h-mod__ico--b"><x-mx.icon name="shield" :size="22"/></span>
          <h2>{{ __('Administration du réseau') }}</h2>
          <p>{{ __('Réservé à l’équipe MX-CONNECT et aux administrateurs du réseau (double authentification).') }}</p>
          <a class="h-btn h-btn--ghost" href="{{ route('network.login') }}">{{ __('Administration') }}</a>
        </div>
      </div>
    </div>
  </main>
  @include('home.partials.footer')
</body>
</html>
