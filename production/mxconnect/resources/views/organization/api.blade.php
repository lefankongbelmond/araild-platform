{{-- Jetons d'API de l'organisation (phase 7, lot I1). --}}
@php $field = 'mt-1 h-10 w-full rounded-lg border border-ink/15 bg-white px-3 text-sm'; $plain = session('api_token'); @endphp
<x-layouts.organization title="{{ __('API') }}">
  <x-tenant.hero icon="zap" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Accès par API') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Pour relier vos propres outils (tableur, logiciel RH ou de gestion) aux données de cet espace, en lecture seule.') }}</x-slot:subtitle>
  </x-tenant.hero>

  @if ($plain)
    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm" role="status">
      <b>{{ __('Votre jeton (affiché une seule fois) :') }}</b>
      <div class="mt-2 flex flex-wrap items-center gap-2"><code id="api-token" class="min-w-0 break-all rounded bg-white px-2 py-1 font-mono text-xs select-all" dir="ltr">{{ $plain }}</code>
        <button type="button" data-copy="api-token" class="rounded-md border border-ink/15 bg-white px-3 py-1 text-xs font-semibold">{{ __('Copier') }}</button></div>
      <p class="mt-2 text-xs text-ink/60">{{ __('Gardez-le comme un mot de passe. En cas de doute, révoquez-le et créez-en un autre.') }}</p>
    </div>
  @endif

  <x-tenant.panel class="mt-6 p-6">
    <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Nouveau jeton') }}</h2>
    <form method="POST" action="{{ route('org.api.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf
      <label class="block text-sm font-medium">{{ __('Nom (usage)') }}<input name="name" required maxlength="120" value="{{ old('name') }}" placeholder="{{ __('Ex. tableur de suivi') }}" class="{{ $field }}"></label>
      <label class="block text-sm font-medium">{{ __('Validité') }}<select name="days" class="{{ $field }}">@foreach (\App\Support\OrganizationApi::DURATIONS as $dd)<option value="{{ $dd }}" @selected($dd === 90)>{{ __(':n jours', ['n' => $dd]) }}</option>@endforeach</select></label>
      <fieldset class="sm:col-span-2"><legend class="text-sm font-medium">{{ __('Données accessibles') }}</legend>
        @foreach ($scopes as $k => $v)<label class="mt-2 flex items-start gap-2 text-sm"><input type="checkbox" name="scopes[]" value="{{ $k }}" class="mt-1" checked> <span>{{ $v }} <code class="text-xs text-ink/50" dir="ltr">{{ $k }}</code></span></label>@endforeach
      </fieldset>
      <div class="sm:col-span-2"><button class="h-10 rounded-lg bg-pine px-4 text-sm font-semibold text-white">{{ __('Créer le jeton') }}</button></div>
    </form>
    <p class="mt-4 text-xs text-ink/55">{{ __('Documentation :') }} <a href="{{ route('developers.api') }}" class="text-pine underline">{{ route('developers.api') }}</a> · {{ __('Lecture seule, 60 requêtes par minute, jamais de donnée nominative d’adhérent ni de santé.') }}</p>
  </x-tenant.panel>

  <x-tenant.panel class="mt-6">
    @if ($tokens->isEmpty())
      <p class="p-6 text-sm text-ink/55">{{ __('Aucun jeton.') }}</p>
    @else
      <ul class="divide-y divide-ink/5">
        @foreach ($tokens as $t)
          <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
            <span class="min-w-0"><b>{{ $t->name }}</b> · <code class="text-xs" dir="ltr">{{ $t->prefix }}…</code> · {{ $t->stateLabel() }}
              <span class="block text-xs text-ink/55">{{ implode(', ', (array) $t->scopes) }} · {{ __('expire le :date', ['date' => $t->expires_at->format('d/m/Y')]) }}
                · {{ __('dernier usage : :date', ['date' => $t->last_used_at?->format('d/m/Y H:i') ?? __('jamais')]) }}@if($t->created_by_name) · {{ $t->created_by_name }}@endif</span></span>
            @if (! $t->revoked_at)
              <form method="POST" action="{{ route('org.api.revoke', $t->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Révoquer ce jeton ? Les outils qui l’utilisent n’auront plus accès.')) }})">@csrf
                <button class="h-9 rounded-lg border border-clay/40 px-3 text-sm text-clay">{{ __('Révoquer') }}</button></form>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
  <script>
    document.querySelectorAll('[data-copy]').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = document.getElementById(b.getAttribute('data-copy')).textContent.trim(), old = b.textContent;
        if (navigator.clipboard) { navigator.clipboard.writeText(t).then(function () { b.textContent = {{ \Illuminate\Support\Js::from(__('Copié')) }}; setTimeout(function () { b.textContent = old; }, 1800); }, function () {}); }
      });
    });
  </script>
</x-layouts.organization>
