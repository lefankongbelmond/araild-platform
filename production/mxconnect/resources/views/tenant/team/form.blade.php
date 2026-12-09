@php
  $field = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm focus:border-pine focus:outline-none';
  $editing = $member->exists;
  $L = \App\Support\TenantNav::ROLE_LABELS; $D = \App\Support\TenantNav::ROLE_DESCRIPTIONS;
  $sel = old('roles', $current);
  $allMfa = collect(array_keys($L))->every(fn ($r) => in_array($r, config('mxconnect.mfa_required_roles', []), true));
  $exclusive = collect(config('mxconnect.exclusive_roles', []))->map(fn ($r) => $L[$r] ?? $r)->implode(' ' . __('et') . ' ');
  $pairs = collect(config('mxconnect.incompatible_role_pairs', []))->map(fn ($p) => ($L[$p[0]] ?? $p[0]) . ' / ' . ($L[$p[1]] ?? $p[1]))->implode(' ; ');
@endphp
<x-layouts.tenant :title="$editing ? __('Modifier :name', ['name' => $member->name]) : __('Ajouter une personne')">
  <a href="{{ route('team.index') }}" class="text-sm text-pine hover:underline">{{ __('← Équipe et rôles') }}</a>
  <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $editing ? $member->name : __('Ajouter une personne à l’équipe') }}</h1>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <form method="POST" action="{{ $editing ? route('team.update', $member->id) : route('team.store') }}" class="mt-6 max-w-3xl space-y-4 rounded-lg border border-ink/10 bg-white p-5">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-medium">{{ __('Prénom *') }}<input name="first_name" required maxlength="120" value="{{ old('first_name', $member->first_name) }}" class="{{ $field }}"></label>
      <label class="block text-sm font-medium">{{ __('Nom *') }}<input name="last_name" required maxlength="120" value="{{ old('last_name', $member->last_name) }}" class="{{ $field }}"></label>
      @if ($editing)
        <div class="text-sm"><div class="font-medium">{{ __('E-mail (identifiant)') }}</div><div class="mt-2 text-ink/70">{{ $member->email }}</div></div>
      @else
        <label class="block text-sm font-medium">{{ __('E-mail (identifiant de connexion) *') }}<input type="email" name="email" required maxlength="180" value="{{ old('email') }}" class="{{ $field }}"></label>
      @endif
      <label class="block text-sm font-medium">{{ __('Téléphone') }}<input name="phone" maxlength="20" value="{{ old('phone', $member->phone) }}" class="{{ $field }}"></label>
      @if ($antennas->isNotEmpty())
        <label class="block text-sm font-medium">{{ __('Antenne') }}
          <select name="antenna_id" class="{{ $field }}"><option value="">{{ __('Toutes / siège') }}</option>@foreach ($antennas as $a)<option value="{{ $a->id }}" @selected((int) old('antenna_id', $member->antenna_id) === $a->id)>{{ $a->name }}</option>@endforeach</select></label>
      @endif
    </div>
    <fieldset class="space-y-2 text-sm">
      <legend class="font-medium">{{ __('Rôles *') }}</legend>
      @foreach ($L as $code => $label)
        <label class="flex items-start gap-3 rounded-md border border-ink/10 px-3 py-2">
          <input type="checkbox" name="roles[]" value="{{ $code }}" class="mt-1" @checked(in_array($code, (array) $sel, true))>
          <span><b>{{ __($label) }}</b>@if (! $allMfa && in_array($code, config('mxconnect.mfa_required_roles', []), true)) <span class="text-xs text-ink/45">{{ __('· double authentification obligatoire') }}</span>@endif
            <span class="block text-xs text-ink/55">{{ __($D[$code] ?? '') }}</span></span>
        </label>
      @endforeach
      @if ($pairs)<p class="text-xs text-ink/45">{{ __('Incompatibles (contrôle « 4 yeux ») : :pairs.', ['pairs' => $pairs]) }}@if ($exclusive) {{ __(':roles : jamais cumulés avec un autre rôle.', ['roles' => $exclusive]) }}@endif</p>@endif
      @if ($allMfa)<p class="text-xs text-ink/45">{{ __('Double authentification (application d’authentification sur téléphone) obligatoire pour tous les rôles.') }}</p>@endif
    </fieldset>
    <label class="block text-sm font-medium">{{ __('Prestataire représenté') }} <span class="font-normal text-ink/50">{{ __('(uniquement pour le rôle « Prestataire de soins »)') }}</span>
      <select name="care_provider_id" class="{{ $field }}">
        <option value="">—</option>
        @foreach ($providers as $id => $name)<option value="{{ $id }}" @selected((int) old('care_provider_id', $member->care_provider_id) === (int) $id)>{{ $name }}</option>@endforeach
      </select>
      @if ($providers->isEmpty())<span class="mt-1 block text-xs font-normal text-ink/50">{{ __('Aucun prestataire conventionné : ajoutez-le d’abord dans') }} <a class="text-pine underline" href="{{ route('providers.index') }}">{{ __('Prestataires conventionnés') }}</a>.</span>@endif
    </label>
    @unless ($editing)
      <p class="rounded-md bg-mist px-3 py-2 text-xs text-ink/60">{{ __('Un mot de passe provisoire sera affiché une seule fois après l’enregistrement. Aucun mot de passe n’est envoyé par e-mail.') }}</p>
    @endunless
    <div class="flex gap-3">
      <button class="rounded-md bg-pine px-5 py-2 text-sm font-medium text-white hover:bg-navy">{{ $editing ? __('Enregistrer') : __('Ajouter à l’équipe') }}</button>
      <a href="{{ route('team.index') }}" class="px-3 py-2 text-sm text-ink/60 hover:underline">{{ __('Annuler') }}</a>
    </div>
  </form>
</x-layouts.tenant>
