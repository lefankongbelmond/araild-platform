{{-- Programme partenaire MX-CONNECT (lot PA1, 2026-12-30) : présentation honnête + candidature.
     Aucune promesse chiffrée : la rémunération est fixée dans le contrat signé avec ARAILD. --}}
@php
  $arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
  $steps = [
    ['handshake', 'g', __('1. Candidature'), __('Vous décrivez votre activité et votre réseau (mutuelles, ONG, collectivités, entreprises).')],
    ['check', 'b', __('2. Examen et contrat'), __('L’équipe MX-CONNECT examine votre candidature. Si elle est retenue, les conditions du partenariat sont fixées dans un contrat signé avec ARAILD.')],
    ['link', 'g', __('3. Code et lien'), __('Vous recevez un accès à l’espace organisation avec votre code partenaire, votre lien de recommandation et son QR code.')],
    ['chart', 'b', __('4. Suivi'), __('Vous suivez les visites de votre lien et les demandes de démonstration qu’il a apportées, sans les coordonnées des personnes.')],
  ];
@endphp
<!DOCTYPE html>
<html {!! \App\Support\Locales::htmlAttributes() !!}>
<head>
  @include('home.partials.head')
  <title>{{ __('Programme partenaire · MX-CONNECT') }}</title>
  <meta name="description" content="{{ __('Devenez partenaire de MX-CONNECT : faites connaître la plateforme aux mutuelles de santé de votre réseau.') }}">
</head>
<body class="h-body">
  @include('home.partials.header', ['current' => 'partners'])
  <main id="contenu">
    <section class="h-section">
      <div class="h-wrap">
        <div class="h-center"><span class="h-eyebrow">{{ __('Programme partenaire') }}</span>
          <h1 class="h-title">{{ __('Faites connaître MX-CONNECT aux mutuelles de votre réseau') }}</h1>
          <p class="h-sub">{{ __('Consultants, ONG, associations, intégrateurs : si vous accompagnez des mutuelles de santé, vous pouvez devenir partenaire et recommander la plateforme avec votre propre lien.') }}</p></div>
      </div>
      <div class="h-wrap h-modules" style="margin-top:28px">
        <div class="h-modules__box">
          @foreach ($steps as [$ico, $c, $t, $d])
            <div class="h-mod"><span class="h-mod__ico h-mod__ico--{{ $c }}"><x-mx.icon :name="$ico" :size="22"/></span><div><b>{{ $t }}</b><span>{{ $d }}</span></div></div>
          @endforeach
        </div>
      </div>
    </section>

    <section class="h-section h-section--alt" id="candidature">
      <div class="h-wrap h-contact">
        <div>
          <span class="h-eyebrow">{{ __('Candidature') }}</span>
          <h2 class="h-title">{{ __('Devenir partenaire') }}</h2>
          <p class="h-sub">{{ __('Aucun engagement et aucun paiement ne sont demandés pour candidater. Rien n’est dû, ni par vous ni à vous, avant la signature d’un contrat.') }}</p>
          <div class="h-contact__list">
            <div><span class="h-round"><x-mx.icon name="shield" :size="20"/></span><span>{{ __('La plateforme ne détient jamais de fonds : aucune commission n’est versée ni encaissée en ligne.') }}</span></div>
            <div><span class="h-round"><x-mx.icon name="eye-off" :size="20"/></span><span>{{ __('Vous ne voyez jamais l’identité des personnes qui demandent une démonstration par votre lien.') }}</span></div>
            <div><span class="h-round"><x-mx.icon name="clock" :size="20"/></span><span>{{ __('Une demande est attribuée à votre code si elle est envoyée dans les 90 jours suivant la visite de votre lien.') }}</span></div>
          </div>
        </div>
        <div class="h-form">
          @if (session('partner_ok'))
            <p class="h-ok" role="status">{{ session('partner_ok') }}</p>
          @elseif (! \App\Services\Partner\PartnerProgramService::ready())
            <p class="h-sub">{{ __('Les candidatures seront ouvertes après la prochaine mise à jour de la plateforme.') }}</p>
          @else
          <form method="POST" action="{{ route('partners.apply') }}">
            @csrf
            <div class="h-row">
              <div><label for="p-name">{{ __('Nom et prénom') }}</label><input id="p-name" name="contact_name" value="{{ old('contact_name') }}" required maxlength="160" autocomplete="name">@error('contact_name')<p class="h-err">{{ $message }}</p>@enderror</div>
              <div><label for="p-org">{{ __('Structure') }}</label><input id="p-org" name="organisation" value="{{ old('organisation') }}" required maxlength="180" autocomplete="organization" placeholder="{{ __('Votre nom si vous êtes indépendant') }}">@error('organisation')<p class="h-err">{{ $message }}</p>@enderror</div>
            </div>
            <label for="p-kind">{{ __('Vous êtes') }}</label>
            <select id="p-kind" name="kind" required>@foreach ($kinds as $k => $v)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ $v }}</option>@endforeach</select>
            @error('kind')<p class="h-err">{{ $message }}</p>@enderror
            <div class="h-row">
              <div><label for="p-email">{{ __('E-mail') }}</label><input id="p-email" type="email" name="email" value="{{ old('email') }}" required maxlength="180" autocomplete="email">@error('email')<p class="h-err">{{ $message }}</p>@enderror</div>
              <div><label for="p-phone">{{ __('Téléphone') }}</label><input id="p-phone" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></div>
            </div>
            <div class="h-row">
              <div><label for="p-country">{{ __('Pays') }}</label><input id="p-country" name="country" value="{{ old('country') }}" maxlength="120" autocomplete="country-name"></div>
              <div><label for="p-city">{{ __('Ville') }}</label><input id="p-city" name="city" value="{{ old('city') }}" maxlength="120" autocomplete="address-level2"></div>
            </div>
            <label for="p-msg">{{ __('Votre réseau et vos activités (facultatif)') }}</label>
            <textarea id="p-msg" name="message" maxlength="2000">{{ old('message') }}</textarea>
            <div class="h-hp" aria-hidden="true"><label for="p-web">{{ __('Ne pas remplir') }}</label><input id="p-web" name="website" tabindex="-1" autocomplete="off"></div>
            <label class="h-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('J’accepte que l’équipe MX-CONNECT traite ma candidature et me recontacte.') }}</span></label>
            @error('consent')<p class="h-err">{{ $message }}</p>@enderror
            <button class="h-btn h-btn--grad" style="margin-top:20px;width:100%">{{ __('Envoyer ma candidature') }} {!! $arrow !!}</button>
          </form>
          @endif
        </div>
      </div>
    </section>
  </main>
  @include('home.partials.footer')
</body>
</html>
