{{-- Relier un compte du personnel d'une mutuelle à « Mes espaces » (lot S4, 2026-12-09). --}}
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('Relier un espace') }} · MX-CONNECT</title>
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'login'])
  <main class="h-section h-section--alt" id="contenu" style="min-height:70vh">
    <div class="h-wrap">
      <div class="h-login-card" style="max-width:560px;margin:0 auto">
        @if (! $t)
          <h2>{{ __('Ce lien n’est plus valable') }}</h2>
          <p>{{ __('Il a déjà servi ou a expiré (10 minutes). Recommencez depuis le back-office de la mutuelle.') }}</p>
          <a class="h-btn h-btn--ghost" href="{{ route('spaces.index') }}">{{ __('Mes espaces') }}</a>
        @else
          <h2>{{ __('Relier un espace') }}</h2>
          <p>{{ __('Relier votre compte du personnel de :mutual (:label) à votre compte personnel :me ?', ['mutual' => $t->mutual->name, 'label' => $t->label, 'me' => auth('member')->user()->name]) }}</p>
          <p>{{ __('Vous le retrouverez dans « Mes espaces ». La connexion à la mutuelle restera demandée à chaque fois, avec sa double authentification.') }}</p>
          <form method="POST" action="{{ route('spaces.accept', $token) }}">@csrf
            <button class="h-btn h-btn--grad">{{ __('Relier') }}</button>
          </form>
          <a href="{{ route('spaces.index') }}" style="text-align:center;font-size:14px">{{ __('Annuler') }}</a>
        @endif
      </div>
    </div>
  </main>
  @include('home.partials.footer')
</body>
</html>
