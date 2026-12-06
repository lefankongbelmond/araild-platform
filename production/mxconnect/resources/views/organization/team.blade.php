@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm focus:border-pine focus:outline-none'; $me = auth('org')->id(); @endphp
<x-layouts.organization title="{{ __('Équipe et accès') }}">
  <x-tenant.hero icon="users" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Équipe et accès') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Chaque personne a son propre compte, un rôle dans l’organisation et la double authentification obligatoire. Il reste toujours au moins un administrateur actif.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @include('organization._temp-password')
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <x-tenant.panel class="mt-6" title="{{ __('Ajouter une personne') }}" icon="user-plus">
    <form method="POST" action="{{ route('org.team.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:px-6 lg:grid-cols-3">@csrf
      <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('E-mail (identifiant)') }}<input type="email" name="email" required maxlength="180" value="{{ old('email') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('Téléphone') }}<input name="phone" maxlength="30" value="{{ old('phone') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('Rôle') }}<select name="role" class="{{ $f }}">@foreach ($roles as $k => $v)<option value="{{ $k }}" @selected(old('role') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <div class="sm:col-span-2 lg:col-span-3"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Ajouter') }}</button>
        <p class="mt-2 text-xs text-ink/50">{{ __('Un mot de passe provisoire est généré et affiché une seule fois. Si la personne a déjà un compte d’organisation, elle est simplement rattachée.') }}</p></div>
    </form>
  </x-tenant.panel>

  <x-tenant.panel class="mt-6" :title="__('Équipe (:count)', ['count' => $members->count()])" icon="users">
    <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
      @foreach ($members as $mb)
        @php $acc = $mb->account; $isMe = $mb->organization_account_id === $me; @endphp
        <li class="py-4 text-sm {{ $mb->active ? '' : 'text-ink/45' }}">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0"><b>{{ $acc?->name }}</b>@if($isMe) <span class="text-xs text-ink/50">{{ __('(vous)') }}</span>@endif
              <div class="break-all text-xs text-ink/55">{{ $acc?->email }} · {{ $mb->roleLabel() }}</div></div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              @if (! $mb->active)<span class="rounded-full bg-mist px-2 py-0.5">{{ __('Désactivé') }}</span>
              @elseif ($acc && ! $acc->active)<span class="rounded-full bg-mist px-2 py-0.5">{{ __('Compte désactivé') }}</span>
              @elseif ($acc?->must_change_password)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('Mot de passe provisoire') }}</span>
              @elseif (! $acc?->mfa_enabled)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('Double authentification à activer') }}</span>
              @else<span class="rounded-full bg-leaf-50 px-2 py-0.5 text-leaf-700">{{ __('Actif') }}</span>@endif
              <span class="text-ink/45">{{ __('Dernière connexion : :date', ['date' => $acc?->last_login_at?->format('d/m/Y H:i') ?? __('jamais')]) }}</span>
            </div>
          </div>
          <details class="mt-2">
            <summary class="cursor-pointer text-sm font-medium text-pine">{{ __('Rôle et accès') }}</summary>
            <div class="mt-3 flex flex-wrap items-end gap-3">
              <form method="POST" action="{{ route('org.team.update', $mb->id) }}" class="flex flex-wrap items-end gap-3">@csrf
                <label class="block text-sm font-medium">{{ __('Rôle') }}<select name="role" class="{{ $f }}">@foreach ($roles as $k => $v)<option value="{{ $k }}" @selected($mb->role === $k)>{{ __($v) }}</option>@endforeach</select></label>
                <button class="rounded-md bg-pine px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Enregistrer') }}</button>
              </form>
            </div>
            @unless ($isMe)
              <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
                <form method="POST" action="{{ route('org.team.toggle', $mb->id) }}">@csrf
                  <button class="text-sm {{ $mb->active ? 'text-clay' : 'text-pine' }} hover:underline">{{ $mb->active ? __('Désactiver l’accès') : __('Rétablir l’accès') }}</button></form>
                <form method="POST" action="{{ route('org.team.password', $mb->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Créer un nouveau mot de passe provisoire pour cette personne ?')) }})">@csrf
                  <button class="text-sm text-clay hover:underline">{{ __('Nouveau mot de passe provisoire') }}</button></form>
                <form method="POST" action="{{ route('org.team.mfa', $mb->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Réinitialiser la double authentification de cette personne ?')) }})">@csrf
                  <button class="text-sm text-clay hover:underline">{{ __('Réinitialiser la double authentification') }}</button></form>
              </div>
            @endunless
          </details>
        </li>
      @endforeach
    </ul>
  </x-tenant.panel>
</x-layouts.organization>
