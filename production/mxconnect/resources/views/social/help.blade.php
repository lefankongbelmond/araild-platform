{{-- Centre d'aide et retours bêta (2026-11-09). Les réponses décrivent les fonctions réellement disponibles. --}}
@php
  $faq = [
    [__('Comment publier ?'), __('Depuis l’accueil, touchez « Quoi de neuf » ou le bouton + : texte, jusqu’à 6 photos ou une vidéo (100 Mo et 15 minutes au plus). Les photos sont nettoyées de leurs métadonnées (position GPS, appareil).')],
    [__('Suivre une organisation, est-ce adhérer ?'), __('Non. Suivre une organisation affiche ses publications dans votre fil. L’adhésion à une mutuelle est une démarche distincte, depuis la page de la mutuelle (« Adhérer en ligne » quand elle le propose).')],
    [__('Comment m’engager ou soutenir un projet ?'), __('Ouvrez un projet puis « Je m’engage » ou « Soutenir ». L’organisation reçoit votre demande et vous répond ; vous suivez son état dans Profil → Mes opportunités. MX-CONNECT ne collecte aucun argent : un soutien financier se convient directement avec l’organisation.')],
    [__('Comment écrire à une mutuelle ?'), __('Sur la page de la mutuelle, touchez « Message ». Vos échanges se trouvent dans l’onglet Messages ; seuls vous et la mutuelle les voient.')],
    [__('J’ai oublié mon mot de passe'), __('Sur l’écran de connexion, « Mot de passe oublié ? » : un lien est envoyé à votre adresse e-mail. Un compte sans e-mail ne peut pas encore être récupéré (pas d’envoi de SMS pour l’instant) : ajoutez une adresse e-mail dans Paramètres.')],
    [__('Recevrai-je des notifications sur mon téléphone ?'), __('Pendant la bêta, les notifications s’affichent dans l’application (cloche) et, si vous l’avez choisi, par e-mail. Les notifications Android « push » arriveront dans une prochaine version.')],
    [__('Mes informations de santé sont-elles visibles ?'), __('Non. Aucune donnée médicale n’est demandée ni publiée sur le réseau social. N’en publiez pas : c’est une règle de la communauté.')],
    [__('Comment signaler un contenu ?'), __('Touchez « … » sur une publication, un commentaire, un profil ou une page, puis « Signaler ». La modération du réseau examine chaque signalement.')],
    [__('Quelles autorisations utilise l’application ?'), __('Uniquement l’accès à Internet. Pour publier une photo, Android vous laisse choisir un fichier ; la caméra n’est utilisée que si vous choisissez « Prendre une photo ». Ni contacts, ni position, ni SMS.')],
  ];
@endphp
<x-layouts.social title="{{ __('Centre d’aide') }}" active="menu">
  <section class="mx-card mx-card__pad mx-stack">
    <h1 style="font-size:22px">{{ __('Centre d’aide') }}</h1>
    <form method="GET" action="{{ route('social.help') }}" class="mx-row" style="gap:8px;flex-wrap:wrap" role="search">
      <input class="mx-input" id="aide-q" aria-label="{{ __('Chercher dans les questions des mutuelles') }}" name="q" value="{{ $q ?? '' }}" maxlength="80" placeholder="{{ __('Chercher : cotisation, carte, droits…') }}" style="flex:1;min-width:0">
      <button class="mx-btn mx-btn--primary">{{ __('Chercher') }}</button>
    </form>
    @if (($results ?? null) !== null)
      <div class="mx-stack" style="gap:6px">
        <h2 class="mx-card__title" style="margin:6px 0 0">{{ trans_choice(':count réponse des mutuelles|:count réponses des mutuelles', $results->count(), ['count' => $results->count()]) }}</h2>
        @forelse ($results as $r)
          <details style="border-bottom:1px solid var(--mx-border);padding:10px 0"><summary style="font-weight:600;cursor:pointer;color:var(--mx-heading)">{{ $r->question }} <span class="mx-small mx-muted" style="font-weight:400">· {{ $r->mutual?->name }}</span></summary>
            <p class="mx-small" style="margin:8px 0 0;line-height:1.55;white-space:pre-line">{{ $r->answer }}</p>
            <p class="mx-small" style="margin:6px 0 0"><a href="{{ route('social.mutual', [$r->mutual->slug, 'onglet' => 'questions']) }}#question-{{ $r->id }}">{{ __('Voir les questions de :name', ['name' => $r->mutual->name]) }}</a></p></details>
        @empty
          <p class="mx-small mx-muted">{{ __('Aucune réponse trouvée. Essayez un autre mot, ou écrivez directement à votre mutuelle depuis sa page.') }}</p>
        @endforelse
      </div>
    @endif
    <h2 class="mx-card__title" style="margin:6px 0 0">{{ __('Utiliser MX-CONNECT') }}</h2>
    @foreach ($faq as [$q, $a])
      <details style="border-bottom:1px solid var(--mx-border);padding:10px 0"><summary style="font-weight:600;cursor:pointer;color:var(--mx-heading)">{{ $q }}</summary><p class="mx-small" style="margin:8px 0 0;line-height:1.55">{{ $a }}</p></details>
    @endforeach
    <p class="mx-small"><a href="{{ route('social.legal.show', ['type' => 'community']) }}">{{ __('Règles communautaires') }}</a> · <a href="{{ route('social.privacy') }}">{{ __('Confidentialité') }}</a> · <a href="{{ route('social.account.deletion') }}">{{ __('Supprimer mon compte') }}</a></p>
  </section>

  <section class="mx-card mx-card__pad mx-stack" style="margin-top:12px" id="retour">
    <h2 class="mx-card__title">{{ __('Votre avis sur la version bêta') }}</h2>
    <p class="mx-small mx-muted">{{ __('Un problème, une idée ? Votre message est lu par l’équipe MX-CONNECT. N’y indiquez aucune information médicale.') }}</p>
    <form method="POST" action="{{ route('social.feedback.store') }}" class="mx-stack">
      @csrf
      <fieldset style="border:0;padding:0;margin:0"><legend class="mx-label">{{ __('C’est…') }}</legend>
        <div class="mx-row" style="flex-wrap:wrap;gap:8px">
          @foreach (\App\Models\Social\BetaFeedback::CATEGORIES as $k => $l)
            <label class="mx-chip"><input type="radio" name="category" value="{{ $k }}" @checked(old('category', 'bug') === $k)> {{ __($l) }}</label>
          @endforeach
        </div>
      </fieldset>
      <div class="mx-field"><label class="mx-label" for="fb-msg">{{ __('Message') }}</label><textarea class="mx-textarea" id="fb-msg" name="message" maxlength="3000" required>{{ old('message') }}</textarea>@error('message')<p class="mx-error">{{ $message }}</p>@enderror</div>
      <div class="mx-field"><label class="mx-label" for="fb-screen">{{ __('Écran concerné (facultatif)') }}</label><input class="mx-input" id="fb-screen" name="screen" maxlength="120" value="{{ old('screen', request('ecran')) }}" placeholder="{{ __('Ex. : fil d’actualité, page d’un projet…') }}"></div>
      <div class="mx-field"><label class="mx-label" for="fb-device">{{ __('Téléphone et version d’Android (facultatif)') }}</label><input class="mx-input" id="fb-device" name="device" maxlength="160" value="{{ old('device') }}" placeholder="{{ __('Ex. : Tecno Spark 10, Android 13') }}"></div>
      @guest('member')<div class="mx-field"><label class="mx-label" for="fb-contact">{{ __('Pour vous répondre (facultatif)') }}</label><input class="mx-input" id="fb-contact" name="contact" maxlength="180" value="{{ old('contact') }}" placeholder="{{ __('E-mail ou téléphone') }}"></div>@endguest
      <button class="mx-btn mx-btn--primary">{{ __('Envoyer mon retour') }}</button>
    </form>
  </section>
</x-layouts.social>
