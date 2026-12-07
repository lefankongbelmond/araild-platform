<x-layouts.social title="{{ __('Compte annonceur') }}" active="annonceur">
  <section class="mx-card mx-card__pad mx-stack">
    <h1 style="font-size:22px">{{ __('Compte annonceur') }}</h1>
    <p class="mx-small mx-muted">{{ __('Sponsorisez une publication (la vôtre ou celle d’une page que vous gérez) pour la faire apparaître dans le fil d’un plus grand nombre de membres, avec la mention « Sponsorisé ».') }}</p>
  </section>

  @if (! $advertiser)
    <form class="mx-card mx-card__pad mx-stack" method="POST" action="{{ route('social.ads.save') }}">
      @csrf
      <input type="hidden" name="retour" value="{{ request('retour') }}">
      <h2 class="mx-card__title">{{ __('Ouvrir mon compte annonceur') }}</h2>
      <div class="mx-grid-2">
        <div class="mx-field"><label class="mx-label" for="ad-name">{{ __('Nom affiché *') }}</label><input class="mx-input" id="ad-name" name="display_name" required maxlength="160" value="{{ old('display_name', auth('member')->user()->name) }}">@error('display_name')<p class="mx-error">{{ $message }}</p>@enderror</div>
        <div class="mx-field"><label class="mx-label" for="ad-org">{{ __('Organisation') }}</label><input class="mx-input" id="ad-org" name="organisation" maxlength="160" value="{{ old('organisation') }}"></div>
        <div class="mx-field"><label class="mx-label" for="ad-phone">{{ __('Téléphone *') }}</label><input class="mx-input" id="ad-phone" name="phone" required maxlength="40" value="{{ old('phone', auth('member')->user()->phone) }}">@error('phone')<p class="mx-error">{{ $message }}</p>@enderror</div>
        <div class="mx-field"><label class="mx-label" for="ad-mail">{{ __('E-mail') }}</label><input class="mx-input" id="ad-mail" type="email" name="email" maxlength="180" value="{{ old('email', auth('member')->user()->email) }}"></div>
        <div class="mx-field"><label class="mx-label" for="ad-city">{{ __('Ville') }}</label><input class="mx-input" id="ad-city" name="city" maxlength="120" value="{{ old('city', auth('member')->user()->city) }}"></div>
      </div>
      <label class="mx-check"><input type="checkbox" name="accept" value="1" required> <span>{{ __('J’accepte les règles de la publicité sur MX-CONNECT : aucune promesse de guérison, aucun médicament sans autorisation, aucune donnée médicale personnelle. Les publications sponsorisées restent soumises à la modération.') }}</span></label>
      @error('accept')<p class="mx-error">{{ $message }}</p>@enderror
      <div><button class="mx-btn mx-btn--primary">{{ __('Ouvrir mon compte annonceur') }}</button></div>
    </form>
  @else
    <section class="mx-card mx-card__pad mx-stack">
      <div class="mx-row mx-between mx-row--wrap" style="gap:8px">
        <div><b>{{ $advertiser->display_name }}</b>@if($advertiser->organisation) · {{ $advertiser->organisation }}@endif<div class="mx-xs mx-muted">{{ $advertiser->phone }}@if($advertiser->email) · {{ $advertiser->email }}@endif</div></div>
        @if ($advertiser->status !== 'active')<span class="mx-badge" style="color:var(--mx-danger)">{{ __('Compte suspendu') }}</span>@endif
      </div>
      <p class="mx-small"><b>{{ __('Comment sponsoriser ?') }}</b> {{ __('Ouvrez le menu « ⋯ » d’une de vos publications (ou d’une publication de votre page) puis « Sponsoriser cette publication ».') }}</p>
      <div class="mx-alert mx-alert--info"><b>{{ __('Paiement :') }}</b> {{ $instructions }}<br><span class="mx-xs">{{ $campay ? __('Vous pouvez aussi payer par Mobile Money (MTN, Orange) avec CamPay depuis la campagne ci-dessous : le paiement est confirmé automatiquement, puis l’administration du réseau vérifie la publication et active la campagne.') : __('MX-CONNECT n’encaisse aucun paiement en ligne : la campagne est activée par l’administration du réseau après vérification de votre paiement.') }}</span></div>
      @if ($pendingTx)
        @include('payments._campay-wait', ['tx' => $pendingTx, 'statusUrl' => route('social.sponsor.campay.status', $pendingTx->id), 'doneUrl' => route('social.ads')])
      @endif
    </section>

    <section class="mx-card">
      <div class="mx-card__head"><h2 class="mx-card__title">{{ __('Mes campagnes (:count)', ['count' => $campaigns->count()]) }}</h2></div>
      @forelse ($campaigns as $c)
        <article class="mx-card__pad mx-stack" style="gap:8px;border-top:1px solid var(--mx-border)">
          <div class="mx-row mx-between mx-row--wrap" style="gap:8px">
            <b>SP-{{ $c->id }} · <a href="{{ route('social.post', $c->post_id) }}">{{ \Illuminate\Support\Str::limit($c->post?->body ?: __('Publication'), 60) }}</a></b>
            <span @class(['mx-badge', 'mx-badge--blue' => $c->status === 'active'])>{{ $c->statusLabel() }}</span>
          </div>
          <div class="mx-xs mx-muted">{{ __('Du :start au :end · Budget :amount · :count affichages prévus', ['start' => $c->starts_on->format('d/m/Y'), 'end' => $c->ends_on->format('d/m/Y'), 'amount' => $c->money($c->budget_minor), 'count' => \App\Support\Locales::number($c->max_impressions)]) }}
            @if($c->target_city) · {{ __('Ville : :name', ['name' => $c->target_city]) }}@endif @if($c->target_interest) · {{ __('Intérêt :') }} {{ __(\App\Http\Controllers\Social\AccountController::INTERESTS[$c->target_interest] ?? $c->target_interest) }}@endif</div>
          <div class="mx-stats" style="padding:0">
            <span><b>{{ number_format($c->impressions, 0, ',', ' ') }}</b> {{ __('affichages') }}</span>
            <span><b>{{ number_format($c->clicks, 0, ',', ' ') }}</b> {{ __('clics') }}</span>
            <span><b>{{ $c->money($c->spentMinor()) }}</b> {{ __('consommés') }}</span>
          </div>
          @if ($c->admin_note)<p class="mx-xs"><b>{{ __('Note de l’administration :') }}</b> {{ $c->admin_note }}</p>@endif
          @php $paidByCampay = $c->status === 'pending_payment' && str_starts_with((string) $c->payment_reference, 'CamPay '); @endphp
          @if ($paidByCampay)
            <p class="mx-xs"><b>{{ __('Paiement Mobile Money confirmé (:ref).', ['ref' => $c->payment_reference]) }}</b> {{ __('L’administration du réseau vérifie la publication puis active la campagne.') }}</p>
          @elseif ($c->status === 'pending_payment' && $campay && \App\Payments\CamPay\CamPayService::isXaf($c->currency))
            <form method="POST" action="{{ route('social.sponsor.campay', $c->id) }}" class="mx-row mx-row--wrap" style="gap:8px;align-items:flex-end">
              @csrf
              <div class="mx-field mx-grow" style="min-width:200px"><label class="mx-label" for="cp-{{ $c->id }}">{{ __('Payer :amount par Mobile Money (MTN ou Orange)', ['amount' => $c->money($c->budget_minor)]) }}</label><input class="mx-input" id="cp-{{ $c->id }}" name="phone" maxlength="30" inputmode="tel" autocomplete="tel" value="{{ $defaultPhone }}" placeholder="6 70 00 00 00" required></div>
              <button class="mx-btn mx-btn--primary mx-btn--sm">{{ __('Payer avec CamPay') }}</button>
            </form>
            @if ($campayDemo)<p class="mx-xs mx-muted">{{ __('Mode démo CamPay : environnement de test.') }}</p>@endif
            <p class="mx-xs mx-muted">{{ __('Ou payez selon les instructions et indiquez la référence :') }}</p>
          @endif
          @if ($c->status === 'pending_payment' && ! $paidByCampay)
            <form method="POST" action="{{ route('social.sponsor.payment', $c->id) }}" class="mx-row mx-row--wrap" style="gap:8px;align-items:flex-end">
              @csrf
              <div class="mx-field mx-grow" style="min-width:200px"><label class="mx-label" for="pay-{{ $c->id }}">{{ __('Référence de votre paiement') }}</label><input class="mx-input" id="pay-{{ $c->id }}" name="payment_reference" maxlength="120" value="{{ $c->payment_reference }}" placeholder="{{ __('Ex. identifiant de transaction Mobile Money') }}"></div>
              <button class="mx-btn mx-btn--primary mx-btn--sm">{{ $c->payment_reference ? __('Mettre à jour') : __('Envoyer la référence') }}</button>
            </form>
            @if ($c->payment_reference)<p class="mx-xs mx-muted">{{ __('Référence transmise : en attente de vérification par l’administration.') }}</p>@endif
          @endif
          <div class="mx-row" style="gap:6px">
            @foreach (['pause' => ['active', __('Mettre en pause')], 'reprendre' => ['paused', __('Reprendre')], 'annuler' => ['pending_payment', __('Annuler la demande')]] as $act => [$st, $lbl])
              @if ($c->status === $st && ! ($act === 'annuler' && $paidByCampay))<form method="POST" action="{{ route('social.sponsor.action', $c->id) }}">@csrf<input type="hidden" name="action" value="{{ $act }}"><button class="mx-btn mx-btn--ghost mx-btn--sm">{{ $lbl }}</button></form>@endif
            @endforeach
          </div>
        </article>
      @empty
        <p class="mx-card__pad mx-small mx-muted">{{ __('Aucune campagne pour l’instant.') }}</p>
      @endforelse
    </section>
  @endif
</x-layouts.social>
