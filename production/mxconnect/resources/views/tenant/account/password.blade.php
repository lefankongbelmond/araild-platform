@php $field = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm focus:border-pine focus:outline-none'; @endphp
<x-layouts.tenant title="{{ __('Mon mot de passe') }}">
  <div class="mx-auto mt-6 max-w-md">
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Mon mot de passe') }}</h1>
    @if ($forced)<p class="mt-2 rounded-md border border-ink/10 bg-amber-50 px-3 py-2 text-sm">{{ __('Vous utilisez un mot de passe provisoire : choisissez votre mot de passe personnel pour continuer.') }}</p>@endif
    @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('account.password.update') }}" class="mt-6 space-y-4 rounded-lg border border-ink/10 bg-white p-5">
      @csrf
      <label class="block text-sm font-medium">{{ __('Mot de passe actuel') }}{{ $forced ? ' ' . __('(provisoire)') : '' }}<input type="password" name="current_password" required autocomplete="current-password" class="{{ $field }}"></label>
      <label class="block text-sm font-medium">{{ __('Nouveau mot de passe') }}<input type="password" name="password" required minlength="10" autocomplete="new-password" class="{{ $field }}"></label>
      <label class="block text-sm font-medium">{{ __('Confirmer le nouveau mot de passe') }}<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" class="{{ $field }}"></label>
      <p class="text-xs text-ink/45">{{ __('10 caractères minimum, avec des lettres et des chiffres. Ne le communiquez à personne.') }}</p>
      <button class="w-full rounded-md bg-pine px-5 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Enregistrer') }}</button>
    </form>

    {{-- « Mes espaces » (écosystème, lot S4 — 2026-12-09) : relier ce compte au compte personnel MX-CONNECT. --}}
    @if (! $forced && Route::has('account.spaces') && \App\Support\TenantAccess::can('account.spaces'))
      <section id="mes-espaces" class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
        <h2 class="font-semibold text-navy">{{ __('Mes espaces') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Ajoutez ce compte à « Mes espaces » de votre compte personnel MX-CONNECT (réseau social, portail adhérent) pour retrouver tous vos espaces au même endroit. Aucun accès n’est partagé : la connexion à la mutuelle reste demandée.') }}</p>
        <form method="POST" action="{{ route('account.spaces') }}" class="mt-3">@csrf
          <button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm font-medium text-navy hover:bg-mist">{{ __('Ajouter à Mes espaces') }}</button>
        </form>
        <p class="mt-2 text-xs text-ink/45">{{ __('Vous serez dirigé vers votre compte personnel pour confirmer (lien valable 10 minutes).') }}</p>
      </section>
    @endif
  </div>
</x-layouts.tenant>
