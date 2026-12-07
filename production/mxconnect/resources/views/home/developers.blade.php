{{-- Documentation de l'API des organisations (phase 7, lot I1), générée depuis la description OpenAPI. --}}
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('API des organisations · MX-CONNECT') }}</title>
  <meta name="description" content="{{ __('Documentation de l’API MX-CONNECT des fédérations, entreprises et partenaires : lecture seule, par jeton.') }}">
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'developers'])
  <main id="contenu" class="h-section">
    <div class="h-wrap" style="max-width:920px">
      <span class="h-eyebrow">{{ __('Développeurs') }}</span>
      <h1 class="h-title">{{ __('API des organisations') }}</h1>
      <p class="h-sub">{{ __('Les fédérations, entreprises et partenaires peuvent relier leurs propres outils à MX-CONNECT, en lecture seule, avec un jeton créé par l’administrateur de leur espace (menu « API »).') }}</p>

      <h2 style="margin-top:28px;font-size:20px">{{ __('Principes') }}</h2>
      <ul style="line-height:1.7;padding-inline-start:20px">
        <li>{{ __('Adresse de base :') }} <code dir="ltr" style="word-break:break-all">{{ $spec['servers'][0]['url'] }}</code></li>
        <li>{{ __('Authentification : en-tête') }} <code dir="ltr">Authorization: Bearer mxo_…</code></li>
        <li>{{ __('Jeton affiché une seule fois, valable 30, 90 ou 365 jours, révocable à tout moment.') }}</li>
        <li>{{ __('60 requêtes par minute et par jeton ; au-delà, réponse 429.') }}</li>
        <li>{{ __('Montants en unités mineures de leur devise, jamais convertis.') }}</li>
        <li>{{ __('Jamais de donnée nominative d’adhérent ni de donnée de santé ; pour une entreprise, aucun salarié nommé.') }}</li>
        <li>{{ __('Description OpenAPI 3.1 :') }} <a href="{{ route('orgapi.openapi') }}" dir="ltr">{{ route('orgapi.openapi') }}</a></li>
      </ul>

      <h2 style="margin-top:28px;font-size:20px">{{ __('Portées par type d’organisation') }}</h2>
      @foreach ($scopes as $type => $list)
        <p style="margin:12px 0 4px"><b>{{ __(\App\Models\Central\Organization::TYPES[$type] ?? $type) }}</b></p>
        <ul style="padding-inline-start:20px;line-height:1.6">@foreach ($list as $k => $v)<li><code dir="ltr">{{ $k }}</code> — {{ __($v) }}</li>@endforeach</ul>
      @endforeach

      <h2 style="margin-top:28px;font-size:20px">{{ __('Points d’accès') }}</h2>
      @foreach ($spec['paths'] as $path => $ops)
        @php $o = $ops['get']; @endphp
        <div style="margin-top:14px;padding:14px 16px;border:1px solid rgba(11,37,89,.12);border-radius:12px;background:#fff">
          <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center"><span style="font-weight:700;color:#2E9E4F">GET</span> <code dir="ltr" style="word-break:break-all">{{ $path }}</code></div>
          <p style="margin:6px 0 0"><b>{{ $o['summary'] }}</b></p>
          <p style="margin:4px 0 0;font-size:14px;color:#475467">{{ $o['description'] }}</p>
        </div>
      @endforeach

      <h2 style="margin-top:28px;font-size:20px">{{ __('Exemple') }}</h2>
      <pre dir="ltr" style="overflow-x:auto;padding:14px;border-radius:12px;background:#0B2559;color:#fff;font-size:13px">curl -H "Authorization: Bearer mxo_VOTRE_JETON" {{ $spec['servers'][0]['url'] }}/organisation</pre>
      <p style="font-size:14px;color:#475467">{{ __('Erreurs : 401 jeton absent, invalide, expiré ou révoqué ; 403 portée insuffisante ou type d’organisation différent ; 429 trop de requêtes. Corps JSON :') }} <code dir="ltr">{"error": "…", "message": "…"}</code></p>
    </div>
  </main>
  @include('home.partials.footer')
</body>
</html>
