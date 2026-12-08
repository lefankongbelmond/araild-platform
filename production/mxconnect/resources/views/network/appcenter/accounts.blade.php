{{-- App Center → Comptes et appareils (lot N2 — 2027-01-04). Comptes membres, dernier appareil, mode, réseau, pays, ville, sexe déclarés. --}}
@php
  use App\Models\Social\AccountDevice as D;
  use App\Services\AccountsDashboardService as A;
  $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
  $sel = 'mt-1 block w-full rounded-md border border-ink/15 bg-white px-2 py-2';
  $lbl = fn (array $map, $k, string $empty) => ($k !== null && $k !== '' && isset($map[$k])) ? __($map[$k]) : $empty;
  $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '—';
  $breakdowns = $sum ? [
    __('Appareils') => [$sum['types'], D::TYPES, __('Pas encore vu')],
    __('Mode') => [$sum['modes'], D::MODES, __('Non communiqué')],
    __('Réseau') => [$sum['nets'], D::NETWORKS, __('Non communiqué')],
    __('Sexe déclaré') => [$sum['genders'], D::GENDERS, __('Non renseigné')],
  ] : [];
@endphp
<x-layouts.network :title="__('Comptes et appareils')">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
      <p class="text-xs font-semibold uppercase tracking-[.14em] text-leaf-600">{{ __('App Center') }}</p>
      <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ __('Comptes et appareils') }}</h1>
      <p class="mt-1 max-w-3xl text-sm text-ink/60">{{ __('Comptes du réseau social (hors démonstration) avec l’appareil utilisé le plus récemment. Pays, ville et sexe sont déclarés par chaque personne (facultatifs). Le type de réseau n’est connu que si le navigateur le communique.') }}</p>
    </div>
    @if ($ready)
      <div class="flex flex-wrap gap-2">
        <a href="{{ route('network.appcenter.accounts.export', $f) }}" class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Exporter (Excel)') }}</a>
        <a href="{{ route('network.appcenter.accounts.export', $f + ['format' => 'csv']) }}" class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm font-medium hover:border-pine">{{ __('CSV') }}</a>
      </div>
    @endif
  </div>

  @if (! $ready)
    <p class="mt-6 rounded-lg border border-ink/10 bg-white p-4 text-sm text-ink/60">{{ __('La mise à jour n’est pas encore appliquée : ouvrez le site une fois pour lancer les migrations.') }}</p>
  @else
    <details id="acc-filters" class="mt-4 rounded-lg border border-ink/10 bg-white text-sm" @if ($f) open @endif>
    <summary class="cursor-pointer p-4 font-medium">{{ __('Filtres') }}@if ($f) · {{ trans_choice(':count actif|:count actifs', count($f), ['count' => count($f)]) }}@endif</summary>
    <form method="GET" class="grid gap-3 border-t border-ink/10 p-4 sm:grid-cols-2 lg:grid-cols-4">
      <label class="block font-medium">{{ __('Nom, e-mail ou téléphone') }}<input name="q" value="{{ $f['q'] ?? '' }}" maxlength="80" class="{{ $sel }}"></label>
      <label class="block font-medium">{{ __('Dernière activité') }}<select name="seen" class="{{ $sel }}"><option value="">{{ __('Toutes') }}</option>@foreach (A::PERIODS as $k => $v)<option value="{{ $k }}" @selected(($f['seen'] ?? '') === (string) $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Pays') }}<select name="country" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach ($countries as $iso => $c)<option value="{{ $iso }}" @selected(($f['country'] ?? '') === $iso)>{{ $c[1] }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Ville') }}<input name="city" value="{{ $f['city'] ?? '' }}" maxlength="80" class="{{ $sel }}"></label>
      <label class="block font-medium">{{ __('Sexe') }}<select name="gender" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach (D::GENDERS as $k => $v)<option value="{{ $k }}" @selected(($f['gender'] ?? '') === $k)>{{ __($v) }}</option>@endforeach<option value="none" @selected(($f['gender'] ?? '') === 'none')>{{ __('Non renseigné') }}</option></select></label>
      <label class="block font-medium">{{ __('Appareil') }}<select name="type" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach (D::TYPES as $k => $v)<option value="{{ $k }}" @selected(($f['type'] ?? '') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Système') }}<select name="os" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach ($oses as $o)<option value="{{ $o }}" @selected(($f['os'] ?? '') === $o)>{{ $o }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Mode') }}<select name="mode" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach (D::MODES as $k => $v)<option value="{{ $k }}" @selected(($f['mode'] ?? '') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Réseau') }}<select name="net" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach (D::NETWORKS as $k => $v)<option value="{{ $k }}" @selected(($f['net'] ?? '') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Notifications sur l’appareil') }}<select name="push" class="{{ $sel }}"><option value="">{{ __('Toutes') }}</option>@foreach (A::PUSH as $k => $v)<option value="{{ $k }}" @selected(($f['push'] ?? '') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Statut') }}<select name="status" class="{{ $sel }}"><option value="">{{ __('Tous') }}</option>@foreach (A::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ __($v) }}</option>@endforeach</select></label>
      <div class="flex items-end gap-2"><button class="rounded-md bg-navy px-4 py-2 font-medium text-white">{{ __('Filtrer') }}</button>
        @if ($f)<a href="{{ route('network.appcenter.accounts') }}" class="rounded-md border border-ink/15 px-3 py-2 hover:border-pine">{{ __('Effacer') }}</a>@endif</div>
    </form>
    </details>
    <script>if (window.innerWidth >= 1024) document.getElementById('acc-filters').open = true;</script>

    <div class="mt-6 grid gap-4 md:grid-cols-3">
      <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Comptes') }}</div><div class="mt-1 text-2xl font-semibold">{{ $n($sum['total']) }}</div></div>
      <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Actifs sur 30 jours') }}</div><div class="mt-1 text-2xl font-semibold text-pine">{{ $n($sum['active30']) }}</div></div>
      <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Avec notifications sur un appareil') }}</div><div class="mt-1 text-2xl font-semibold">{{ $n($sum['push']) }}</div></div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2">
      @foreach ($breakdowns as $title => [$counts, $map, $empty])
        <section class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
          <h2 class="font-medium">{{ $title }}</h2>
          <ul class="mt-2 flex flex-wrap gap-2">
            @forelse ($counts as $k => $c)
              <li class="rounded-full bg-paper px-3 py-1 ring-1 ring-ink/[.06]">{{ $lbl($map, $k, $empty) }} · <b>{{ $n($c) }}</b></li>
            @empty
              <li class="text-ink/50">—</li>
            @endforelse
          </ul>
        </section>
      @endforeach
      <section class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <h2 class="font-medium">{{ __('Pays déclarés (8 premiers)') }}</h2>
        <ul class="mt-2 flex flex-wrap gap-2">
          @forelse ($sum['countries'] as $k => $c)
            <li class="rounded-full bg-paper px-3 py-1 ring-1 ring-ink/[.06]">{{ $k !== '' ? ($countries[$k][1] ?? $k) : __('Non renseigné') }} · <b>{{ $n($c) }}</b></li>
          @empty
            <li class="text-ink/50">—</li>
          @endforelse
        </ul>
      </section>
      <section class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <h2 class="font-medium">{{ __('Systèmes') }}</h2>
        <ul class="mt-2 flex flex-wrap gap-2">
          @forelse ($sum['oses'] as $k => $c)
            <li class="rounded-full bg-paper px-3 py-1 ring-1 ring-ink/[.06]">{{ $k }} · <b>{{ $n($c) }}</b></li>
          @empty
            <li class="text-ink/50">—</li>
          @endforelse
        </ul>
      </section>
    </div>

    <section class="mt-6 rounded-lg border border-ink/10 bg-white text-sm">
      <h2 class="border-b border-ink/10 p-4 font-medium">{{ trans_choice(':count compte|:count comptes', $rows->total(), ['count' => $n($rows->total())]) }}</h2>
      <ul class="divide-y divide-ink/5">
        @forelse ($rows as $r)
          <li class="p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <b class="min-w-0 text-navy">{{ trim($r->first_name . ' ' . $r->last_name) }}</b>
              <span class="rounded-full px-2 py-0.5 text-xs {{ $r->suspended_at ? 'bg-clay/10 text-clay' : 'bg-pine/10 text-pine' }}">{{ $r->suspended_at ? __('Suspendu') : __('Actif') }}</span>
            </div>
            <div class="mt-1 text-xs text-ink/60">{{ collect([$r->email, $r->phone])->filter()->implode(' · ') ?: '—' }} · {{ __('inscrit le :date', ['date' => \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y')]) }}</div>
            <dl class="mt-2 grid gap-x-4 gap-y-1 text-xs sm:grid-cols-2 lg:grid-cols-4">
              <div><dt class="inline text-ink/50">{{ __('Dernière activité') }} :</dt> <dd class="inline">{{ $dt($r->last_seen_at) }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Dernière connexion') }} :</dt> <dd class="inline">{{ $dt($r->last_login_at) }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Appareil') }} :</dt> <dd class="inline">{{ $r->device_type ? $lbl(D::TYPES, $r->device_type, '—') . ($r->os || $r->browser ? ' · ' . collect([$r->os, $r->browser])->filter()->implode(' · ') : '') : '—' }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Mode') }} :</dt> <dd class="inline">{{ $r->device_type ? $lbl(D::MODES, $r->app_mode, __('Non communiqué')) : '—' }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Réseau') }} :</dt> <dd class="inline">{{ $r->device_type ? $lbl(D::NETWORKS, $r->net_type, __('Non communiqué')) . ($r->net_effective ? ' (' . strtoupper($r->net_effective) . ')' : '') : '—' }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Pays') }} :</dt> <dd class="inline">{{ $countries[$r->country_code][1] ?? '—' }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Ville') }} :</dt> <dd class="inline" style="overflow-wrap:anywhere">{{ $r->city ?: '—' }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Sexe') }} :</dt> <dd class="inline">{{ $lbl(D::GENDERS, $r->gender, '—') }}</dd></div>
              <div><dt class="inline text-ink/50">{{ __('Notifications') }} :</dt> <dd class="inline">{{ $r->push_devices ? trans_choice(':count appareil|:count appareils', $r->push_devices, ['count' => $r->push_devices]) : __('non') }}</dd></div>
              @if ($showIp)<div><dt class="inline text-ink/50">{{ __('Dernière adresse IP') }} :</dt> <dd class="inline break-all" dir="ltr">{{ $r->last_ip ?: '—' }}</dd></div>@endif
            </dl>
          </li>
        @empty
          <li class="p-4 text-ink/50">{{ __('Aucun compte ne correspond à ces filtres.') }}</li>
        @endforelse
      </ul>
      @if ($rows->hasPages())<div class="border-t border-ink/10 p-4">{{ $rows->links() }}</div>@endif
    </section>

    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-4 text-sm">
      <h2 class="font-medium">{{ __('Protection des données') }}</h2>
      <ul class="mt-2 list-disc space-y-1 pl-5 text-ink/70">
        <li>{{ __('Adresse IP : seule la dernière est gardée, effacée automatiquement après 90 jours sans activité ; visible du super-administrateur et de l’administrateur sécurité seulement.') }}</li>
        <li>{{ __('Aucune localisation : le pays et la ville sont ceux que la personne a déclarés.') }}</li>
        <li>{{ __('Chaque téléchargement est enregistré (personne, date, filtres, nombre de lignes). Ces données doivent figurer dans la politique de confidentialité avant toute utilisation.') }}</li>
      </ul>
      <h3 class="mt-4 font-medium">{{ __('Derniers téléchargements') }}</h3>
      <ul class="mt-2 space-y-1 text-xs text-ink/60">
        @forelse ($exports as $e)
          <li>{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d/m/Y H:i') }} · {{ $e->network_user_name }} · {{ trans_choice(':count ligne|:count lignes', $e->rows, ['count' => $e->rows]) }} · {{ strtoupper($e->format) }}@if ($e->with_ip) · {{ __('avec adresses IP') }}@endif</li>
        @empty
          <li>{{ __('Aucun téléchargement pour le moment.') }}</li>
        @endforelse
      </ul>
    </section>
  @endif
</x-layouts.network>
