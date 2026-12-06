@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm'; @endphp
<x-layouts.organization title="{{ __('Paramètres') }}">
  <x-tenant.hero icon="lock" kicker="{{ __('Espace organisation') }}" tone="teal">
    <x-slot:title>{{ __('Paramètres du compte') }}</x-slot:title>
    <x-slot:subtitle>{{ $account->email }} · {{ __('dernière connexion :date', ['date' => $account->last_login_at?->format('d/m/Y H:i') ?? '—']) }} · {{ __('double authentification') }} {{ $account->mfa_enabled ? __('active') : __('à activer') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <div class="mt-6 grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('org.settings.update') }}">@csrf
      <x-tenant.panel title="{{ __('Mes informations') }}" icon="users">
        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:px-6">
          <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name', $account->first_name) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name', $account->last_name) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Téléphone') }}<input name="phone" maxlength="30" value="{{ old('phone', $account->phone) }}" class="{{ $f }}"></label>
          <p class="text-xs text-ink/50 sm:col-span-2">{{ __('L’adresse e-mail sert d’identifiant : pour la changer, demandez à l’administrateur de votre organisation.') }}</p>
          <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Enregistrer') }}</button></div>
        </div>
      </x-tenant.panel>
    </form>
    <form method="POST" action="{{ route('org.settings.password') }}">@csrf
      <x-tenant.panel title="{{ __('Mot de passe') }}" icon="lock">
        <div class="grid gap-4 p-5 sm:px-6">
          <label class="block text-sm font-medium">{{ __('Mot de passe actuel') }}<input type="password" name="current_password" required autocomplete="current-password" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Nouveau mot de passe') }} <span class="font-normal text-ink/50">{{ __('(10 caractères au moins, lettres et chiffres)') }}</span><input type="password" name="password" required autocomplete="new-password" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Confirmer') }}<input type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $f }}"></label>
          <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Changer le mot de passe') }}</button></div>
        </div>
      </x-tenant.panel>
    </form>
  </div>
  <x-tenant.panel class="mt-6" title="{{ __('Mes organisations') }}" icon="library">
    <ul class="divide-y divide-ink/5 px-5 pb-4 text-sm sm:px-6">
      @foreach ($orgMemberships as $ms)
        <li class="py-2"><b>{{ $ms->organization?->name }}</b> <span class="text-ink/55">· {{ $ms->organization?->typeLabel() }} · {{ $ms->roleLabel() }}</span></li>
      @endforeach
    </ul>
  </x-tenant.panel>
</x-layouts.organization>
