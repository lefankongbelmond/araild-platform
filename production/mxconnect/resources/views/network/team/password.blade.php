@php $f = 'mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm outline-none focus:border-pine focus:ring-4 focus:ring-pine/10'; @endphp
<x-layouts.network :title="__('Mon mot de passe')">
  <div class="mx-auto max-w-2xl">
    <p class="text-xs font-semibold uppercase tracking-[.14em] text-leaf-600">{{ __('Mon compte') }}</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy">{{ $user->must_change_password ? __('Choisissez votre mot de passe') : __('Mon mot de passe') }}</h1>
    @if ($user->must_change_password)<p class="mt-1 text-sm text-ink/60">{{ __('Votre compte a été créé avec un mot de passe provisoire. Remplacez-le par un mot de passe personnel.') }}</p>@endif
    <form method="POST" action="{{ route('network.account.password.update') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">@csrf
      <label class="block text-sm font-medium">{{ $user->must_change_password ? __('Mot de passe provisoire') : __('Mot de passe actuel') }}<input type="password" name="current_password" required autocomplete="current-password" class="{{ $f }}">
        @error('current_password')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
      <label class="block text-sm font-medium">{{ __('Nouveau mot de passe') }} <span class="font-normal text-ink/50">{{ __('(10 caractères au moins, lettres et chiffres)') }}</span><input type="password" name="password" required autocomplete="new-password" class="{{ $f }}">
        @error('password')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
      <label class="block text-sm font-medium">{{ __('Confirmer') }}<input type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $f }}"></label>
      <button class="h-10 w-full rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Enregistrer') }}</button>
    </form>
  </div>
</x-layouts.network>
