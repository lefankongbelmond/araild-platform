@php
  use App\Support\NetworkAccess;
  $f = 'mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm outline-none focus:border-pine focus:ring-4 focus:ring-pine/10';
  // Rubriques montrées dans le tableau des droits : [libellé, route représentative].
  $rubrics = [
      [__('Mutuelles : consulter'), 'network.mutuals.index'],
      [__('Mutuelles : créer, agréer, suspendre, réactiver'), 'network.mutuals.approve'],
      [__('Mutuelles : rétablir l’accès administrateur, mutuelle test'), 'network.mutuals.admin'],
      [__('Santé des espaces, plan de reprise'), 'network.health.index'],
      [__('Consolidation du réseau'), 'network.consolidation.index'],
      [__('Organisations : consulter'), 'network.organizations.index'],
      [__('Organisations : créer, modifier, demander une affiliation'), 'network.organizations.store'],
      [__('Facturation, plans et tarifs'), 'network.billing.index'],
      [__('Demandes de démo'), 'network.demos.index'],
      [__('Réseau social : modération et réglages'), 'network.moderation.index'],
      [__('App Center : consulter'), 'network.appcenter.index'],
      [__('App Center et application Android : modifier'), 'network.appcenter.update'],
      [__('Retours bêta de l’application'), 'network.android.feedback'],
      [__('Configuration : consulter'), 'network.config.index'],
      [__('Configuration : modifier'), 'network.config.currencies.store'],
      [__('Équipe du réseau'), 'network.team.index'],
  ];
  $temp = session('temp_access');
@endphp
<x-layouts.network :title="__('Équipe du réseau')">
  <div>
    <p class="text-xs font-semibold uppercase tracking-[.14em] text-leaf-600">{{ __('Réseau MX-CONNECT') }}</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy sm:text-3xl">{{ __('Équipe du réseau') }}</h1>
    <p class="mt-1 max-w-3xl text-sm text-ink/60">{{ __('Chaque personne a son propre compte, un rôle et la double authentification obligatoire. Les droits de chaque rôle sont fixés par la plateforme et appliqués à chaque page, pas seulement dans le menu.') }}</p>
  </div>

  @if ($temp)
    <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
      <b>{{ __('Accès à transmettre') }}</b> {{ __('(affiché une seule fois) :') }}
      <div class="mt-2 grid gap-1 sm:grid-cols-3">
        <span>{{ __('Adresse :') }} <b class="select-all">{{ route('network.login') }}</b></span>
        <span>{{ __('Identifiant :') }} <b class="select-all">{{ $temp['email'] }}</b></span>
        <span>{{ __('Mot de passe provisoire :') }} <b class="select-all font-mono">{{ $temp['password'] }}</b></span>
      </div>
      <p class="mt-1 text-xs">{{ __('À la première connexion, la personne active la double authentification puis choisit son mot de passe.') }}</p>
    </div>
  @endif

  <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
    <h2 class="text-lg font-bold text-navy">{{ __('Ajouter une personne') }}</h2>
    <form method="POST" action="{{ route('network.team.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
      <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('E-mail (identifiant)') }}<input type="email" name="email" required maxlength="180" value="{{ old('email') }}" class="{{ $f }}">
        @error('email')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
      <label class="block text-sm font-medium">{{ __('Téléphone') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="phone" maxlength="20" value="{{ old('phone') }}" class="{{ $f }}"></label>
      <label class="block text-sm font-medium">{{ __('Rôle') }}<select name="role" class="{{ $f }}">@foreach ($roles as $k => [$label]) <option value="{{ $k }}" @selected(old('role', NetworkAccess::M) === $k)>{{ __($label) }}</option>@endforeach</select></label>
      <div class="flex items-end"><button class="h-10 rounded-xl bg-gradient-to-r from-leaf-500 to-leaf-600 px-5 text-sm font-bold text-white shadow-lg shadow-leaf-500/25">{{ __('Ajouter') }}</button></div>
    </form>
    <p class="mt-3 text-xs text-ink/50">{{ __('Un mot de passe provisoire est généré et affiché une seule fois ; la personne le remplace à sa première connexion.') }}</p>
  </section>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <h2 class="px-5 py-4 text-lg font-bold text-navy sm:px-6">{{ __('Comptes (:count)', ['count' => $users->count()]) }}</h2>
    <ul class="divide-y divide-ink/5">
      @foreach ($users as $u)
        @php $role = $u->getRoleNames()->first(); $isMe = $u->id === $me->id; @endphp
        <li class="px-5 py-4 sm:px-6">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="font-semibold text-navy">{{ $u->name }}@if ($isMe) <span class="text-xs font-normal text-ink/50">{{ __('(vous)') }}</span>@endif</div>
              <div class="text-xs text-ink/55">{{ $u->email }} · {{ $role ? NetworkAccess::label($role) : __('Aucun rôle') }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              @if (! $u->active)<span class="rounded-full bg-mist px-2 py-0.5 text-ink/60">{{ __('Désactivé') }}</span>
              @elseif ($u->must_change_password)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('Mot de passe provisoire') }}</span>
              @elseif (! $u->mfa_enabled)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('Double authentification à activer') }}</span>
              @else<span class="rounded-full bg-leaf-50 px-2 py-0.5 text-leaf-700">{{ __('Actif') }}</span>@endif
              <span class="text-ink/45">{{ __('Dernière connexion : :date', ['date' => $u->last_login_at?->format('d/m/Y H:i') ?? __('jamais')]) }}</span>
            </div>
          </div>
          <div class="mt-3 flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('network.team.role', $u->id) }}" class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto">@csrf
              <label class="sr-only" for="r{{ $u->id }}">{{ __('Rôle') }}</label>
              <select id="r{{ $u->id }}" name="role" class="h-9 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm sm:w-auto">@foreach ($roles as $k => [$label])<option value="{{ $k }}" @selected($role === $k)>{{ __($label) }}</option>@endforeach</select>
              <button class="h-9 rounded-xl bg-navy px-3 text-sm font-semibold text-white">{{ __('Enregistrer le rôle') }}</button>
            </form>
            @unless ($isMe)
              <form method="POST" action="{{ route('network.team.toggle', $u->id) }}">@csrf
                <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm {{ $u->active ? 'text-clay' : 'text-pine' }}">{{ $u->active ? __('Désactiver l’accès') : __('Réactiver l’accès') }}</button></form>
              <form method="POST" action="{{ route('network.team.reset', $u->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Réinitialiser le mot de passe et la double authentification de cette personne ?')) }})">@csrf
                <button class="h-9 rounded-xl px-3 text-sm text-clay hover:underline">{{ __('Réinitialiser le mot de passe et la double authentification') }}</button></form>
            @endunless
          </div>
        </li>
      @endforeach
    </ul>
  </section>

  <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
    <h2 class="text-lg font-bold text-navy">{{ __('Rôles et droits') }}</h2>
    <ul class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
      @foreach ($roles as $k => [$label, $desc])
        <li class="rounded-xl bg-paper p-3 ring-1 ring-ink/[.06]"><b class="text-navy">{{ __($label) }}</b><span class="mt-1 block text-xs text-ink/60">{{ __($desc) }}</span></li>
      @endforeach
    </ul>
    <div class="relative mt-5 overflow-x-auto">
      <table class="w-full text-xs">
        <thead class="text-left text-ink/50"><tr><th class="px-2 py-2 font-medium">{{ __('Rubrique') }}</th>@foreach ($roles as $k => [$label])<th class="px-2 py-2 text-center font-medium">{{ __($label) }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-ink/5">
          @foreach ($rubrics as [$label, $route])
            @php $allowed = NetworkAccess::rolesFor($route) ?? [NetworkAccess::S]; @endphp
            <tr><td class="px-2 py-1.5">{{ $label }}</td>@foreach ($roles as $k => $_)<td class="px-2 py-1.5 text-center">{!! in_array($k, $allowed, true) ? '<span class="text-leaf-600" aria-label="' . e(__('oui')) . '">✓</span>' : '<span class="text-ink/30" aria-label="' . e(__('non')) . '">—</span>' !!}</td>@endforeach</tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
</x-layouts.network>
