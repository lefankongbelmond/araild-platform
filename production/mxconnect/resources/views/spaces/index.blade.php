{{-- « Mes espaces » (écosystème, phase 2, lot S4 — 2026-12-09) : les espaces d'une même personne, sans fusion de comptes. --}}
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('Mes espaces') }} · MX-CONNECT</title>
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'login'])
  <main class="h-section h-section--alt" id="contenu" style="min-height:70vh">
    <div class="h-wrap">
      <div class="h-center"><span class="h-eyebrow">{{ __('Un seul écosystème') }}</span><h1 class="h-title">{{ __('Mes espaces') }}</h1>
        <p class="h-sub">{{ __('Retrouvez ici tous vos espaces MX-CONNECT. Chacun garde sa propre connexion sécurisée : relier un espace ne donne aucun accès, c’est un raccourci.') }}</p></div>

      @foreach (['success' => '#E8F5EC;color:#1E6B37', 'error' => '#FDECEC;color:#9B2C2C'] as $key => $style)
        @if (session($key))<p role="status" style="max-width:880px;margin:0 auto 18px;padding:12px 16px;border-radius:14px;background:{{ $style }}">{{ session($key) }}</p>@endif
      @endforeach

      @if (! $me && empty($open))
        <div class="h-login-card" style="max-width:560px;margin:0 auto">
          <h2>{{ __('Vous n’êtes connecté à aucun espace') }}</h2>
          <p>{{ __('Connectez-vous avec votre compte personnel pour retrouver vos adhésions et les espaces que vous avez reliés.') }}</p>
          <a class="h-btn h-btn--grad" href="{{ route('social.login') }}">{{ __('Connexion à mon compte personnel') }}</a>
          <a href="{{ route('home.login') }}" style="text-align:center;font-size:14px">{{ __('Autres espaces : choisir où se connecter') }}</a>
        </div>
      @endif

      @if (! empty($open))
        <h2 class="mx-spaces__h">{{ __('Ouverts dans ce navigateur') }}</h2>
        <div class="h-login-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))">
          @foreach ($open as $s)
            <div class="h-login-card">
              <span style="font-size:12px;font-weight:700;letter-spacing:.08em;color:#2E9E4F">{{ $s['product'] }}</span>
              <h2>{{ $s['title'] }}</h2>
              <p>{{ $s['name'] }}</p>
              <a class="h-btn h-btn--grad" href="{{ $s['url'] }}">{{ __('Ouvrir') }}</a>
            </div>
          @endforeach
        </div>
      @endif

      @if ($me)
        @if (! empty($linkable))
          <div class="h-login-card" style="margin-top:22px">
            <h2>{{ __('Relier à mon compte personnel') }}</h2>
            <p>{{ __('Vous êtes connecté en même temps à ces espaces : reliez-les à votre compte personnel pour les retrouver ici.') }}</p>
            @foreach ($linkable as $s)
              <form method="POST" action="{{ route('spaces.link') }}" style="flex-direction:row;flex-wrap:wrap;align-items:center;gap:10px;margin-top:0">@csrf
                <input type="hidden" name="kind" value="{{ $s['kind'] }}">
                <span style="flex:1;min-width:180px"><b>{{ $s['title'] }}</b> · {{ $s['name'] }}</span>
                <button class="h-btn h-btn--ghost" style="height:40px">{{ __('Relier') }}</button>
              </form>
            @endforeach
          </div>
        @endif

        <h2 class="mx-spaces__h">{{ __('Mes adhésions') }}</h2>
        @if ($adhesions->isEmpty())
          <p class="h-sub" style="text-align:left">{{ __('Aucune adhésion reliée à votre compte.') }} <a href="{{ route('social.member.index') }}">{{ __('Relier mon adhésion avec le code remis par ma mutuelle') }}</a></p>
        @else
          <div class="h-login-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))">
            @foreach ($adhesions as $a)
              <div class="h-login-card">
                <span style="font-size:12px;font-weight:700;letter-spacing:.08em;color:#2E9E4F">MX-CONNECT MUTUELLE · {{ __('Portail adhérent') }}</span>
                <h2>{{ $a->mutual->name }}</h2>
                <a class="h-btn h-btn--grad" href="{{ route('social.member.dashboard', $a->mutual->slug) }}">{{ __('Mon adhésion') }}</a>
              </div>
            @endforeach
          </div>
        @endif

        <h2 class="mx-spaces__h">{{ __('Espaces reliés') }}</h2>
        @if ($links->isEmpty())
          <p class="h-sub" style="text-align:left">{{ __('Aucun espace relié pour le moment.') }}</p>
        @else
          <div class="h-login-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))">
            @foreach ($links as $row)
              @php $l = $row['link']; @endphp
              <div class="h-login-card">
                <span style="font-size:12px;font-weight:700;letter-spacing:.08em;color:#2E9E4F">{{ match ($l->kind) { 'provider' => 'MX-CONNECT PROVIDER', 'network' => 'MX-CONNECT', 'organization' => 'MX-CONNECT FEDERATION · ENTREPRISE', default => 'MX-CONNECT MUTUELLE' } }}</span>
                <h2>{{ $l->kind === 'mutual_staff' ? ($l->mutual?->name ?? '—') : __(\App\Models\Central\AccountLink::KINDS[$l->kind]) }}</h2>
                <p>{{ $l->kind === 'mutual_staff' ? __('Personnel de la mutuelle') . ' · ' : '' }}{{ $l->label }}</p>
                <a class="h-btn h-btn--grad" href="{{ route('spaces.open', $l->id) }}">{{ __('Ouvrir') }}</a>
                <form method="POST" action="{{ route('spaces.unlink', $l->id) }}" style="margin-top:0">@csrf
                  <button style="background:none;border:0;color:#9B2C2C;font:inherit;font-size:14px;cursor:pointer">{{ __('Retirer ce lien') }}</button>
                </form>
              </div>
            @endforeach
          </div>
        @endif

        <div class="h-login-card" style="margin-top:22px">
          <h2>{{ __('Comment relier un autre espace ?') }}</h2>
          <p>{{ __('Personnel d’une mutuelle : dans le back-office de la mutuelle, touchez l’icône « Mes espaces » en haut de l’écran (ou ouvrez « Mon mot de passe »), puis « Ajouter à Mes espaces ». Espace prestataire ou administration du réseau : connectez-vous à cet espace dans ce navigateur, puis revenez sur cette page.') }}</p>
          <p>{{ __('Chaque espace demande toujours sa propre connexion et, s’il y a lieu, sa double authentification.') }}</p>
        </div>
      @endif
    </div>
  </main>
  <style>.mx-spaces__h{font-size:20px;color:#0B1A3A;margin:30px 0 14px}</style>
  @include('home.partials.footer')
</body>
</html>
