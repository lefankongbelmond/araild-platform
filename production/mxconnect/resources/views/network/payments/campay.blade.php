{{-- Passerelle CamPay (VERSION 2026.12.31) : réglages, essai de connexion, transactions. --}}
@php
  $money = fn ($n) => \App\Support\Locales::number((int) $n) . ' XAF';
  $tone = ['pending' => 'bg-amber-50 text-amber-800', 'successful' => 'bg-leaf-50 text-leaf-700', 'failed' => 'bg-clay/5 text-clay', 'expired' => 'bg-mist text-ink/60'];
@endphp
<x-layouts.network title="{{ __('Paiements CamPay') }}">
  <h1 class="text-2xl font-semibold tracking-tight">{{ __('Paiements CamPay') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Mobile Money (MTN, Orange) au Cameroun pour les ventes d’ARAILD : factures d’abonnement des mutuelles, boosters du réseau social, versements aux partenaires. Les cotisations des adhérents ne passent jamais par ici.') }}</p>

  @unless ($ready)
    <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('Les tables de paiement seront créées à la prochaine mise à jour.') }}</p>
  @else
  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="px-5 py-4 sm:px-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-navy">{{ __('Réglages') }}</h2>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $s->mode === 'live' ? 'bg-leaf-50 text-leaf-700' : 'bg-amber-50 text-amber-800' }}">{{ $s->mode === 'live' ? __('Production : argent réel') : __('Mode démo CamPay') }}</span>
      </div>
      <p class="mt-1 text-sm text-ink/60">{{ __('Identifiants de l’application CamPay (« App username » et « App password »), enregistrés chiffrés : ils ne sont jamais réaffichés. Laissez les champs vides pour garder ceux déjà enregistrés.') }}</p>
      <p class="mt-2 text-sm">{{ __('Identifiants :') }} <b>{{ $s->hasCredentials() ? __('enregistrés') : __('non renseignés') }}</b>@if($s->updated_by_name) · {{ __('dernière modification par :name le :date', ['name' => $s->updated_by_name, 'date' => $s->updated_at?->format('d/m/Y H:i')]) }}@endif</p>
      <p class="mt-2 break-all text-sm">{{ __('Adresse de notification à déclarer dans l’application CamPay (« Webhook ») :') }} <b class="select-all" dir="ltr">{{ $webhook }}</b></p>
    </div>
    @if ($canEdit)
      <form method="POST" action="{{ route('network.payments.campay.update') }}" class="grid gap-3 border-t border-ink/5 px-5 py-4 sm:grid-cols-2 sm:px-6" autocomplete="off">@csrf
        <label class="block text-sm font-medium">{{ __('Mode') }}
          <select name="mode" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm">@foreach (\App\Models\Central\PaymentGatewaySetting::MODES as $k => $v)<option value="{{ $k }}" @selected($s->mode === $k)>{{ __($v) }}</option>@endforeach</select></label>
        <div></div>
        <label class="block text-sm font-medium">{{ __('Nom d’utilisateur de l’application') }}<input name="app_username" maxlength="190" autocomplete="off" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
        <label class="block text-sm font-medium">{{ __('Mot de passe de l’application') }}<input type="password" name="app_password" maxlength="190" autocomplete="new-password" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm">@error('app_password')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
        <fieldset class="sm:col-span-2"><legend class="text-sm font-medium">{{ __('Usages activés') }}</legend>
          <div class="mt-2 flex flex-wrap gap-4 text-sm">
            @foreach (['billing_enabled' => __('Factures d’abonnement des mutuelles'), 'boosters_enabled' => __('Boosters du réseau social'), 'payouts_enabled' => __('Versements aux partenaires')] as $k => $l)
              <label class="flex items-center gap-2"><input type="checkbox" name="{{ $k }}" value="1" @checked($s->{$k})> {{ $l }}</label>
            @endforeach
          </div></fieldset>
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="forget" value="1"> {{ __('Effacer les identifiants enregistrés') }}</label>
        <div class="sm:col-span-2"><button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Enregistrer') }}</button></div>
      </form>
      <form method="POST" action="{{ route('network.payments.campay.test') }}" class="border-t border-ink/5 px-5 py-4 sm:px-6">@csrf
        <button class="h-10 rounded-xl border border-ink/15 px-4 text-sm font-semibold text-navy" @disabled(! $s->hasCredentials())>{{ __('Tester la connexion (solde du compte)') }}</button>
        <span class="ml-2 text-xs text-ink/55">{{ __('Aucun argent ne bouge.') }}</span>
      </form>
    @endif
  </section>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Transactions') }}</h2>
      <div class="flex flex-wrap items-center gap-2 text-sm">
        <a href="{{ route('network.payments.campay') }}" class="rounded-full px-3 py-1 {{ ! $status ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}">{{ __('Toutes') }}</a>
        @foreach (\App\Models\Central\CamPayTransaction::STATUSES as $k => $v)
          <a href="{{ route('network.payments.campay', ['statut' => $k]) }}" class="rounded-full px-3 py-1 {{ $status === $k ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}">{{ __($v) }}</a>
        @endforeach
        <form method="POST" action="{{ route('network.payments.campay.sync') }}">@csrf<button class="rounded-full border border-ink/15 px-3 py-1 text-navy">{{ __('Relire les paiements en attente') }}</button></form>
      </div>
    </div>
    @forelse ($transactions as $t)
      <div class="flex flex-wrap items-start justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6">
        <div class="min-w-0">
          <b>{{ $t->direction === 'withdraw' ? __('Versement') : __('Encaissement') }} · {{ $money($t->amount_minor) }}</b>
          <span class="ml-2 rounded-full px-2 py-0.5 text-xs {{ $tone[$t->status] ?? '' }}">{{ __(\App\Models\Central\CamPayTransaction::STATUSES[$t->status] ?? $t->status) }}</span>
          @if ($t->mode === 'demo')<span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('Démo') }}</span>@endif
          <div class="break-all text-xs text-ink/60">{{ __(\App\Models\Central\CamPayTransaction::PURPOSES[$t->purpose] ?? $t->purpose) }} n° {{ $t->subject_id }} · {{ $t->maskedPhone() }}@if($t->operator) · {{ strtoupper($t->operator) }}@endif · {{ $t->external_reference }}@if($t->campay_code) · {{ $t->campay_code }}@endif</div>
          <div class="text-xs text-ink/50">{{ $t->created_at->format('d/m/Y H:i') }} · {{ $t->initiated_name ?: '—' }}@if($t->applied_at) · {{ __('effet appliqué le :date', ['date' => $t->applied_at->format('d/m/Y H:i')]) }}@endif</div>
          @if ($t->message)<div class="text-xs text-clay">{{ $t->message }}</div>@endif
        </div>
        @if (in_array($t->status, ['pending', 'expired'], true) && $t->reference)
          <form method="POST" action="{{ route('network.payments.campay.sync') }}">@csrf<input type="hidden" name="transaction" value="{{ $t->id }}"><button class="h-9 rounded-xl border border-ink/15 px-3 text-sm text-navy">{{ __('Relire') }}</button></form>
        @endif
      </div>
    @empty
      <p class="border-t border-ink/5 px-5 py-8 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune transaction.') }}</p>
    @endforelse
    @if ($transactions->hasPages())<div class="border-t border-ink/5 px-5 py-3 sm:px-6">{{ $transactions->links() }}</div>@endif
  </section>
  @endunless
</x-layouts.network>
