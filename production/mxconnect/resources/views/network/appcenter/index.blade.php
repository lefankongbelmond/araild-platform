@php
  $L = \App\Support\AppCenter::LABELS;
  $osL = ['windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux', 'android' => 'Android', 'ios' => 'iPhone / iPad', 'chromeos' => 'ChromeOS', 'other' => __('Autre')];
  $brL = ['chrome' => 'Chrome', 'edge' => 'Edge', 'firefox' => 'Firefox', 'safari' => 'Safari', 'samsung' => 'Samsung Internet', 'opera' => 'Opera', 'other' => __('Autre')];
  $public = rtrim(config('app.url'), '/') . '/applications';
@endphp
<x-layouts.network title="{{ __('App Center') }}">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">{{ __('App Center — applications et statistiques') }}</h1>
      <p class="mt-1 text-sm text-ink/60">{{ __('Page publique :') }} <a class="text-pine hover:underline" href="{{ $public }}" target="_blank" rel="noopener">{{ $public }} ↗</a>{{ __('. Statistiques anonymes : ni compte, ni adresse IP, ni donnée de santé.') }}</p>
    </div>
    <form method="GET" class="flex items-center gap-2 text-sm">
      <label for="periode" class="text-ink/60">{{ __('Période') }}</label>
      <select id="periode" name="periode" class="rounded-md border border-ink/15 px-2 py-2" onchange="this.form.submit()">
        @foreach ($periods as $p)<option value="{{ $p }}" @selected($p === $days)>{{ __(':p derniers jours', ['p' => $p]) }}</option>@endforeach
      </select>
    </form>
  </div>

  <div class="mt-4 rounded-lg border border-ink/10 bg-white p-4 text-sm text-ink/70">
    <b class="text-ink">{{ __('Lecture des chiffres.') }}</b> {{ __('Les') }} <b>{{ __('clics') }}</b> {{ __('sur « Installer » ne sont jamais comptés comme des installations. Une installation est') }} <b>{{ __('confirmée') }}</b> {{ __('seulement quand le navigateur la signale (événement d’installation) ou quand l’application est ouverte en mode application. Une installation est') }} <b>{{ __('active') }}</b> {{ __('si l’application a été ouverte dans les :value derniers jours. Les installations faites depuis le menu du navigateur ou l’écran d’accueil sur iPhone ne sont comptées qu’à leur première ouverture.', ['value' => \App\Support\AppCenter::ACTIVE_DAYS]) }}
  </div>

  @foreach ($apps as $key => $app)
    @php $s = $summary[$key] ?? []; $e = $s['events'] ?? []; @endphp
    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <img src="{{ route('appcenter.icon', $key) }}" alt="" class="h-10 w-10 rounded-lg border border-ink/10">
          <div>
            <h2 class="text-lg font-semibold">{{ $app->name }}</h2>
            <p class="text-xs text-ink/60">{{ __('Version :version', ['version' => $app->version]) }} @if ($app->released_on)· {{ __('mise à jour le :date', ['date' => $app->released_on->format('d/m/Y')]) }}@endif
              · @if ($app->enabled)<span class="text-pine">{{ __('active') }}</span>@else<span class="text-clay">{{ __('désactivée') }}</span>@endif
              @if ($app->hasApk()) · {{ __('APK v:version publié', ['version' => $app->apk_version]) }} @endif</p>
          </div>
        </div>
        @if ($canEdit)<a href="{{ route('network.appcenter.edit', $key) }}" class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Gérer l’application') }}</a>@endif
      </div>

      <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="rounded-md bg-pine/10 p-3"><p class="text-xs text-ink/60">{{ __('Installations confirmées (total)') }}</p><p class="text-2xl font-semibold">{{ $s['installs_total'] ?? 0 }}</p></div>
        <div class="rounded-md bg-pine/10 p-3"><p class="text-xs text-ink/60">{{ __('Confirmées sur la période') }}</p><p class="text-2xl font-semibold">{{ $s['installs_period'] ?? 0 }}</p></div>
        <div class="rounded-md bg-pine/10 p-3"><p class="text-xs text-ink/60">{{ __('Installations actives (:value j)', ['value' => \App\Support\AppCenter::ACTIVE_DAYS]) }}</p><p class="text-2xl font-semibold">{{ $s['active'] ?? 0 }}</p></div>
        <div class="rounded-md bg-ink/5 p-3"><p class="text-xs text-ink/60">{{ __('PC · Android (confirmées)') }}</p><p class="text-2xl font-semibold">{{ $s['installs_pc'] ?? 0 }} · {{ $s['installs_android'] ?? 0 }}</p></div>
      </div>

      <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <h3 class="text-sm font-semibold">{{ __('Événements sur :days jours', ['days' => $days]) }}</h3>
          <table class="mt-2 w-full text-sm">
            <tbody>
              @foreach (['click_pc', 'click_android', 'qr', 'guide', 'prompt', 'accepted', 'dismissed', 'installed', 'launched', 'open', 'apk_download'] as $ev)
                <tr class="border-b border-ink/5"><td class="py-1.5 pr-3 text-ink/70">{{ $L[$ev] }}</td><td class="py-1.5 text-right font-medium">{{ $e[$ev] ?? 0 }}</td></tr>
              @endforeach
            </tbody>
          </table>
          <p class="mt-2 text-xs text-ink/50">{{ __('« Ouvertures en mode application » : au plus une par appareil et par jour.') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <h3 class="text-sm font-semibold">{{ __('Par système') }}</h3>
            <table class="mt-2 w-full text-sm"><tbody>
              @forelse ($s['by_os'] ?? [] as $k => $n)<tr class="border-b border-ink/5"><td class="py-1.5">{{ $osL[$k] ?? $k }}</td><td class="py-1.5 text-right font-medium">{{ $n }}</td></tr>
              @empty<tr><td class="py-1.5 text-ink/50">{{ __('Aucune installation confirmée.') }}</td></tr>@endforelse
            </tbody></table>
          </div>
          <div>
            <h3 class="text-sm font-semibold">{{ __('Par navigateur') }}</h3>
            <table class="mt-2 w-full text-sm"><tbody>
              @forelse ($s['by_browser'] ?? [] as $k => $n)<tr class="border-b border-ink/5"><td class="py-1.5">{{ $brL[$k] ?? $k }}</td><td class="py-1.5 text-right font-medium">{{ $n }}</td></tr>
              @empty<tr><td class="py-1.5 text-ink/50">—</td></tr>@endforelse
            </tbody></table>
          </div>
          <div>
            <h3 class="text-sm font-semibold">{{ __('Par version installée') }}</h3>
            <table class="mt-2 w-full text-sm"><tbody>
              @forelse ($s['by_version'] ?? [] as $k => $n)<tr class="border-b border-ink/5"><td class="py-1.5 font-mono text-xs">{{ $k ?: '—' }}</td><td class="py-1.5 text-right font-medium">{{ $n }}</td></tr>
              @empty<tr><td class="py-1.5 text-ink/50">—</td></tr>@endforelse
            </tbody></table>
          </div>
          @if ($key === 'mutuelle')
            <div>
              <h3 class="text-sm font-semibold">{{ __('Par mutuelle') }}</h3>
              <table class="mt-2 w-full text-sm"><tbody>
                @forelse ($s['by_mutual'] ?? [] as $k => $n)<tr class="border-b border-ink/5"><td class="py-1.5">{{ $mutualNames[$k] ?? $k }}</td><td class="py-1.5 text-right font-medium">{{ $n }}</td></tr>
                @empty<tr><td class="py-1.5 text-ink/50">—</td></tr>@endforelse
              </tbody></table>
            </div>
          @endif
        </div>
      </div>
    </section>
  @endforeach
</x-layouts.network>
