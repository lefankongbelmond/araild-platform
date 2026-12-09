@php
  $tones = ['pending' => 'bg-amber-50 text-amber-800 ring-amber-200', 'approved' => 'bg-leaf-50 text-leaf-700 ring-leaf-100', 'suspended' => 'bg-clay/10 text-clay ring-clay/20'];
  $labels = ['pending' => __('En attente d’agrément'), 'approved' => __('Agréée'), 'suspended' => __('Suspendue')];
  $actions = ['approved' => __('Agréée'), 'suspended' => __('Suspendue'), 'reactivated' => __('Réactivée'), 'test_on' => __('Marquée MUTUELLE TEST'), 'test_off' => __('Marquage « test » retiré'), 'test_reset' => __('Données de test réinitialisées')];
  $domain = $mutual->domains->first()?->domain;
  $f = 'mt-1 w-full rounded-xl border border-ink/10 bg-white px-3 py-2.5 text-sm outline-none focus:border-pine focus:ring-4 focus:ring-pine/10';
@endphp
<x-layouts.network :title="$mutual->name">
  <a href="{{ route('network.mutuals.index') }}" class="text-sm font-medium text-pine hover:underline">{{ __('← Mutuelles') }}</a>
  <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
      <h1 class="text-2xl font-bold tracking-tight text-navy sm:text-3xl">{{ $mutual->name }}</h1>
      <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink/60">
        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $tones[$mutual->status] ?? '' }}">{{ $labels[$mutual->status] ?? $mutual->status }}</span>
        <span>{{ $mutual->country?->name }}@if ($mutual->city) · {{ $mutual->city }}@endif</span>
      </div>
    </div>
    <div class="flex flex-wrap gap-2">
      @if ($domain && $mutual->status !== 'suspended')<a href="https://{{ $domain }}/connexion" target="_blank" rel="noopener" class="inline-flex h-10 items-center rounded-xl border border-ink/10 bg-white px-4 text-sm font-semibold text-navy hover:bg-mist">{{ __('Ouvrir son espace ↗') }}</a>@endif
      @can('approve', $mutual)
        <form method="POST" action="{{ route('network.mutuals.approve', $mutual) }}">@csrf<button class="h-10 rounded-xl bg-leaf-600 px-4 text-sm font-bold text-white">{{ __('Agréer la mutuelle') }}</button></form>
      @endcan
      @can('reactivate', $mutual)
        <form method="POST" action="{{ route('network.mutuals.reactivate', $mutual) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Réactiver cette mutuelle ? Son espace sera de nouveau ouvert.')) }})">@csrf<button class="h-10 rounded-xl bg-leaf-600 px-4 text-sm font-bold text-white">{{ __('Réactiver la mutuelle') }}</button></form>
      @endcan
    </div>
  </div>

  @if ($mutual->status === 'suspended')
    <div class="mt-5 rounded-2xl border border-clay/30 bg-clay/5 p-4 text-sm text-clay">
      <b>{{ __('Espace fermé') }}</b> {{ __('depuis le :date : back-office, portail des prestataires et espace des membres affichent « Espace suspendu ». Les données sont conservées.', ['date' => $mutual->suspended_at ? \Illuminate\Support\Carbon::parse($mutual->suspended_at)->format('d/m/Y H:i') : '—']) }}
      @if ($mutual->suspension_reason)<div class="mt-1">{{ __('Motif : :suspension_reason', ['suspension_reason' => $mutual->suspension_reason]) }}</div>@endif
    </div>
  @endif

  @if (session('admin_password'))
    @php [$ae, $ap, $al, $reset] = session('admin_password'); @endphp
    <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm" role="alert">
      <b>{{ $reset ? __('Nouveau mot de passe provisoire de :email', ['email' => $ae]) : __('Mot de passe provisoire de :email', ['email' => $ae]) }}</b> {{ __('— à transmettre en main propre ou par téléphone,') }} <b>{{ __('il ne sera plus affiché') }}</b> :
      <div class="mt-2 flex flex-wrap items-center gap-3"><span class="select-all rounded-lg bg-white px-3 py-1.5 font-mono text-lg tracking-wider">{{ $ap }}</span><span class="break-all text-ink/60">{{ __('Connexion : :al', ['al' => $al]) }}</span></div>
      <p class="mt-2 text-xs text-ink/60">{{ __('À la 1re connexion : choix d’un mot de passe personnel, puis configuration de la double authentification.') }}</p>
    </div>
  @endif
  @if ($errors->any())<div class="mt-5 rounded-xl border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
      <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
        <h2 class="text-lg font-bold text-navy">{{ __('Identité et espace') }}</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
          <div><dt class="text-ink/50">{{ __('Sous-domaine') }}</dt><dd class="break-all font-mono">{{ $domain ?? '—' }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Identifiant') }}</dt><dd class="font-mono">{{ $mutual->id }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Pays') }}</dt><dd>{{ $mutual->country?->name ?? '—' }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Devise') }}</dt><dd>{{ $mutual->currency ? $mutual->currency->code . ' — ' . $mutual->currency->name : '—' }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Langue') }}</dt><dd>{{ $locale?->name ?? '—' }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Région') }}</dt><dd>{{ $mutual->region ?: '—' }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Créée le') }}</dt><dd>{{ $mutual->created_at?->format('d/m/Y') }}</dd></div>
          <div><dt class="text-ink/50">{{ __('Agréée le') }}</dt><dd>{{ $mutual->approved_at?->format('d/m/Y') ?? '—' }}</dd></div>
          <div class="sm:col-span-2"><dt class="text-ink/50">{{ __('Stockage des données') }}</dt>
            <dd>{{ \App\Support\TenantStorage::label($mutual) }}
              <span class="block text-xs text-ink/50">{{ \App\Support\TenantStorage::isPrefixed($mutual)
                ? __('Tables créées automatiquement dans la base centrale, réservées à cette mutuelle (aucune base à créer dans le panneau d’hébergement).')
                : __('Base de données propre à la mutuelle.') }}</span></dd></div>
        </dl>
      </section>

      <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
        <h2 class="text-lg font-bold text-navy">{{ __('Administrateurs de la mutuelle') }}</h2>
        <ul class="mt-3 divide-y divide-ink/5 text-sm">
          @forelse ($admins as $a)
            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 {{ $a->active ? '' : 'text-ink/45' }}">
              <span><b>{{ $a->name }}</b> <span class="break-all text-ink/55">{{ $a->email }}</span></span>
              <span class="text-xs text-ink/55">{{ $a->active ? ($a->mfa ? __('Double authentification active') : __('Double authentification à configurer')) : __('Désactivé') }} · {{ __('dernière connexion : :date', ['date' => $a->last_login ?? __('jamais')]) }}</span>
            </li>
          @empty
            <li class="py-2.5 text-ink/55">{{ __('Aucun administrateur : créez-en un ci-dessous.') }}</li>
          @endforelse
        </ul>
        @can('manageAccess', $mutual)
          <form method="POST" action="{{ route('network.mutuals.admin', $mutual) }}" class="mt-4 grid grid-cols-1 gap-3 rounded-xl bg-paper p-4 sm:grid-cols-3">@csrf
            <p class="text-sm text-ink/70 sm:col-span-3"><b>{{ __('Créer un administrateur ou rétablir un accès') }}</b> {{ __('(mot de passe oublié, téléphone perdu) : un mot de passe provisoire s’affiche une fois ; la double authentification est à reconfigurer. Un compte existant devient « Administrateur » seul.') }}</p>
            <label class="text-sm font-medium sm:col-span-3">{{ __('E-mail *') }}<input type="email" name="admin_email" required maxlength="180" class="{{ $f }}"></label>
            <label class="text-sm font-medium">{{ __('Prénom') }}<input name="admin_first_name" maxlength="120" class="{{ $f }}"></label>
            <label class="text-sm font-medium">{{ __('Nom') }}<input name="admin_last_name" maxlength="120" class="{{ $f }}"></label>
            <div class="flex items-end"><button class="h-11 w-full rounded-xl bg-navy px-4 text-sm font-bold text-white" onclick="return window.confirm({{ \Illuminate\Support\Js::from(__('Générer un mot de passe provisoire pour cette adresse ?')) }})">{{ __('Valider') }}</button></div>
          </form>
        @endcan
      </section>
    </div>

    <div class="min-w-0 space-y-6">
      @can('suspend', $mutual)
        <form id="suspendre" method="POST" action="{{ route('network.mutuals.suspend', $mutual) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-clay/20 sm:p-6" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Suspendre :name ? Son espace sera fermé immédiatement.', ['name' => $mutual->name])) }})">@csrf
          <h2 class="text-lg font-bold text-clay">{{ __('Suspendre la mutuelle') }}</h2>
          <p class="mt-1 text-sm text-ink/60">{{ __('Ferme immédiatement son back-office, le portail de ses prestataires et l’espace de ses membres. Les données sont conservées ; la réactivation rouvre tout.') }}</p>
          <label class="mt-3 block text-sm font-medium">{{ __('Motif *') }}<textarea name="reason" required minlength="5" maxlength="500" rows="3" class="{{ $f }}" placeholder="{{ __('Ex. cotisation SaaS impayée depuis 3 mois') }}">{{ old('reason') }}</textarea></label>
          <button class="mt-3 h-11 w-full rounded-xl bg-clay px-4 text-sm font-bold text-white">{{ __('Suspendre') }}</button>
        </form>
      @endcan

      @can('manageAccess', $mutual)
        @php $isTest = (bool) ($mutual->is_test ?? false); @endphp
        <form method="POST" action="{{ route('network.mutuals.test', $mutual) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">@csrf
          <h2 class="text-lg font-bold text-navy">{{ __('Mutuelle de test') }}</h2>
          <p class="mt-1 text-sm text-ink/60">@if ($isTest)<b>{{ __('Cette mutuelle est la MUTUELLE TEST.') }}</b> {{ __('Ses données servent aux essais (formules d’exemple autorisées).') }}@else {{ __('Une mutuelle de test sert aux essais : formules d’exemple autorisées, données signalées « test ». Ne marquez jamais une mutuelle qui a de vrais adhérents.') }}@endif</p>
          <input type="hidden" name="is_test" value="{{ $isTest ? 0 : 1 }}">
          <label class="mt-3 block text-sm font-medium">{{ __('Motif *') }}<input name="note" required minlength="5" maxlength="300" class="{{ $f }}" placeholder="{{ $isTest ? __('Ex. fin des essais') : __('Ex. mutuelle d’essai de la plateforme') }}"></label>
          <button class="mt-3 h-11 w-full rounded-xl {{ $isTest ? 'bg-clay' : 'bg-navy' }} px-4 text-sm font-bold text-white" onclick="return window.confirm({{ \Illuminate\Support\Js::from($isTest ? __('Retirer le marquage « test » ?') : __('Marquer cette mutuelle comme MUTUELLE TEST ?')) }})">{{ $isTest ? __('Retirer le marquage « test »') : __('Marquer comme mutuelle de test') }}</button>
        </form>

        @if ($isTest)
          <form id="reinitialiser" method="POST" action="{{ route('network.mutuals.test.reset', $mutual) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-clay/20 sm:p-6"
                onsubmit="return window.window.confirm({{ \Illuminate\Support\Js::from(__('Effacer définitivement les données d’essai de :name ? Une sauvegarde est faite avant.', ['name' => $mutual->name])) }})">@csrf
            <h2 class="text-lg font-bold text-clay">{{ __('Réinitialiser les données de test') }}</h2>
            <p class="mt-1 text-sm text-ink/60">{{ __('Efface l’activité d’essai : adhérents, cotisations, soins, pharmacie, trésorerie, comptabilité, réclamations.') }} <b>{{ __('Conservés') }}</b> {{ __(': équipe et rôles, plan comptable, listes de référence, conventions, réglages, journaux d’audit. Une sauvegarde SQL de la mutuelle est faite avant ; si elle échoue, rien n’est effacé. Aucune autre mutuelle n’est touchée.') }}</p>
            @if ($testInventory)
              @php $rows = array_filter($testInventory['reset']); @endphp
              <p class="mt-3 text-sm font-medium text-navy">{{ __('Seront effacés : :count ligne(s)', ['count' => number_format(array_sum($rows), 0, ',', ' ')]) }}{{ $testInventory['links'] ? ' · ' . __(':count compte(s) adhérent délié(s)', ['count' => $testInventory['links']]) : '' }}</p>
              @if ($rows)
                <ul class="mt-1 text-xs text-ink/60">
                  @foreach ($rows as $t => $n)<li>{{ \App\Services\TestDataResetService::LABELS[$t] ?? $t }} : {{ number_format($n, 0, ',', ' ') }}</li>@endforeach
                </ul>
              @endif
              @if ($testInventory['unclassified'])<p class="mt-2 text-sm text-clay">{{ __('Bloqué : table(s) non classée(s) :tables.', ['tables' => implode(', ', $testInventory['unclassified'])]) }}</p>@endif
            @endif
            <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="formulas" value="1" @checked(old('formulas'))> {{ __('Effacer aussi les formules et garanties (:formulas ligne(s))', ['formulas' => array_sum($testInventory['formulas'] ?? [])]) }}</label>
            <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="examples" value="1" @checked(old('examples', true))> {{ __('… puis recharger les formules d’exemple') }}</label>
            <label class="mt-3 block text-sm font-medium">{{ __('Motif *') }}<input name="note" required minlength="5" maxlength="300" value="{{ old('note') }}" class="{{ $f }}" placeholder="{{ __('Ex. remise à zéro avant la démonstration') }}"></label>
            <label class="mt-3 block text-sm font-medium">{{ __('Pour confirmer, saisissez') }} <b>{{ $mutual->slug }}</b> *<input name="confirm" required autocomplete="off" class="{{ $f }}"></label>
            <button class="mt-3 h-11 w-full rounded-xl bg-clay px-4 text-sm font-bold text-white">{{ __('Réinitialiser les données de test') }}</button>
          </form>
        @endif
      @endcan

      <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
        <h2 class="text-lg font-bold text-navy">{{ __('Historique') }}</h2>
        <ol class="mt-3 space-y-3 text-sm">
          @forelse ($history as $h)
            <li class="border-l-2 border-ink/10 pl-3"><b>{{ $actions[$h['action']] ?? $h['action'] }}</b>
              <span class="block text-xs text-ink/55">{{ \Illuminate\Support\Carbon::parse($h['at'])->format('d/m/Y à H:i') }} · {{ $byId[$h['by']] ?? '—' }}</span>
              @if (! empty($h['note']))<span class="block text-ink/70">{{ $h['note'] }}</span>@endif</li>
          @empty
            <li class="text-ink/55">{{ __('Aucun changement d’état enregistré depuis la mise à jour du 02/11/2026.') }}</li>
          @endforelse
        </ol>
      </section>
    </div>
  </div>
</x-layouts.network>
