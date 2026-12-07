{{-- Statistiques du réseau (écosystème, phase 5, lot A2 — 2026-12-28). Taux comparés, médianes, estimations expliquées. --}}
@php
  $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', ' ') . ' %';
  $sgn = fn ($v) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format($v, 1, ',', ' ') . ' %';
  $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
  $y = $r['year']; $t = $r['totals'];
  $labels = ['renewal' => __('Taux de renouvellement'), 'recovery' => __('Taux de recouvrement'), 'growth' => __('Évolution des cotisants'), 'loss' => __('Sinistralité')];
  $hints = [
    'renewal' => __('Part des cotisants de l’an dernier qui ont de nouveau payé cette année (à date égale).'),
    'recovery' => __('Cotisations réglées sur les cotisations appelées de la période.'),
    'growth' => __('Cotisants de l’année comparés à ceux de l’an dernier à la même date.'),
    'loss' => __('Prise en charge des soins validés sur les cotisations encaissées. Plus elle est haute, plus les ressources sont sollicitées.'),
  ];
  $tone = ['best' => 'bg-pine/10 text-pine', 'above' => 'bg-pine/10 text-pine', 'below' => 'bg-amber-50 text-amber-800', 'watch' => 'bg-clay/10 text-clay', 'none' => 'bg-mist text-ink/50'];
  $shown = array_values(array_filter($r['rows'], fn ($x) => $x['state'] === 'ok'));
  $attention = array_values(array_filter($shown, fn ($x) => in_array('watch', $x['position'], true)));
  $quartiles = $r['stats']['renewal']['q1'] !== null || $r['stats']['loss']['q1'] !== null;
@endphp
<x-layouts.network :title="__('Statistiques du réseau')">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
      <h1 class="text-2xl font-semibold tracking-tight">{{ __('Statistiques du réseau') }}</h1>
      <p class="mt-1 text-sm text-ink/60">{{ __('Année :year, calculée au :date, comparée à :prev à date égale (au :pdate). Mêmes définitions que le pilotage de chaque mutuelle.', ['year' => $y, 'date' => $r['cut']->format('d/m/Y'), 'prev' => $y - 1, 'pdate' => $r['prevCut']->format('d/m/Y')]) }}</p>
    </div>
    <a href="{{ route('network.analytics.export', ['annee' => $y, 'test' => $r['withTest'] ? 1 : null]) }}" class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Exporter (Excel)') }}</a>
  </div>

  <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 rounded-lg border border-ink/10 bg-white p-4 text-sm">
    <label class="block font-medium">{{ __('Année') }}<select name="annee" class="mt-1 block w-full rounded-md border border-ink/15 px-2 py-2">@foreach ($years as $yy)<option value="{{ $yy }}" @selected($yy === $y)>{{ $yy }}</option>@endforeach</select></label>
    <label class="flex items-center gap-2"><input type="checkbox" name="test" value="1" @checked($r['withTest'])> {{ __('Inclure la mutuelle de test') }}</label>
    <button class="rounded-md bg-navy px-4 py-2 font-medium text-white">{{ __('Afficher') }}</button>
    <button name="refresh" value="1" class="rounded-md border border-ink/15 px-3 py-2 hover:border-pine">↻ {{ __('Recalculer') }}</button>
    <span class="text-xs text-ink/50">{{ __('Calculé le :date (gardé 5 minutes).', ['date' => $r['computed_at']->format('d/m/Y H:i')]) }}</span>
  </form>

  <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-4">
    <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Mutuelles comparées') }}</div>
      <div class="mt-1 text-2xl font-semibold text-pine">{{ $t['shown'] }}<span class="text-base text-ink/30"> / {{ $t['mutuals'] }}</span></div>
      <div class="mt-1 text-xs text-ink/50">{{ __('Sous le seuil de :n adhérents : :b · erreurs : :e', ['n' => \App\Services\NetworkAnalyticsService::THRESHOLD, 'b' => $t['below'], 'e' => $t['errors']]) }}</div></div>
    <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Adhérents couverts') }}</div>
      <div class="mt-1 text-2xl font-semibold">{{ $n($t['covered']) }}</div><div class="mt-1 text-xs text-ink/50">{{ __('Mutuelles comparées seulement') }}</div></div>
    <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Cotisants de l’année') }}</div>
      <div class="mt-1 text-2xl font-semibold">{{ $n($t['payers']) }}</div>
      <div class="mt-1 text-xs text-ink/50">{{ __(':n l’an dernier à la même date', ['n' => $n($t['payers_prev'])]) }}</div></div>
    <div class="rounded-lg border border-ink/10 bg-white p-4"><div class="text-sm text-ink/50">{{ __('Évolution des cotisants') }}</div>
      <div class="mt-1 text-2xl font-semibold" dir="ltr">{{ $sgn($t['payers_prev'] > 0 ? round(($t['payers'] - $t['payers_prev']) * 100 / $t['payers_prev'], 1) : null) }}</div>
      <div class="mt-1 text-xs text-ink/50">{{ __('Ensemble du réseau, à date égale') }}</div></div>
  </div>

  {{-- Encaissements par devise (jamais additionnés entre devises) --}}
  @if ($t['by_currency'])
    <h2 class="mt-8 font-medium">{{ __('Cotisations encaissées, par devise') }}</h2>
    <div class="mt-2 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
      @foreach ($t['by_currency'] as $cid => $b)
        @php $cur = $currencies[$cid] ?? null; $fmt = fn ($m) => $cur ? $cur->format((int) $m) : $m; @endphp
        <div class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
          <div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-medium">{{ $cur?->code ?? '—' }}</h3><span class="text-xs text-ink/50">{{ trans_choice(':count mutuelle|:count mutuelles', $b['mutuals'], ['count' => $b['mutuals']]) }}</span></div>
          <dl class="mt-2 space-y-1">
            <div class="flex justify-between gap-2"><dt class="text-ink/50">{{ __('Encaissé à date') }}</dt><dd class="font-medium">{{ $fmt($b['collected']) }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink/50">{{ __('L’an dernier à la même date') }}</dt><dd>{{ $fmt($b['collected_prev']) }}</dd></div>
            @if ($r['inProgress'])
              <div class="flex justify-between gap-2"><dt class="text-ink/50">{{ __('Estimation pour l’année') }}</dt>
                <dd>@if ($b['projected_n'] === $b['mutuals'] && $b['mutuals'] > 0)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('Estimation') }}</span> {{ $fmt($b['projected']) }}@else<span class="text-xs text-ink/50">{{ __('Non calculable : :k mutuelle(s) sur :m sans historique suffisant', ['k' => $b['mutuals'] - $b['projected_n'], 'm' => $b['mutuals']]) }}</span>@endif</dd></div>
            @endif
          </dl>
        </div>
      @endforeach
    </div>
  @endif

  {{-- Distribution du réseau --}}
  <h2 class="mt-8 font-medium">{{ __('Repères du réseau') }}</h2>
  <div class="mt-2 grid grid-cols-1 gap-4 md:grid-cols-2">
    @foreach ($labels as $k => $l)
      @php $s = $r['stats'][$k]; $f = fn ($v) => $k === 'growth' ? $sgn($v) : $pct($v); @endphp
      <div class="min-w-0 rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-2"><h3 class="font-medium">{{ $l }}</h3><span class="text-xs text-ink/50">{{ trans_choice(':count mutuelle|:count mutuelles', $s['n'], ['count' => $s['n']]) }}</span></div>
        <p class="mt-1 text-xs text-ink/50">{{ $hints[$k] }}</p>
        <dl class="mt-2 flex justify-between gap-2 text-center">
          <div><dt class="text-xs text-ink/50">{{ __('1er quartile') }}</dt><dd dir="ltr">{{ $f($s['q1']) }}</dd></div>
          <div><dt class="text-xs text-ink/50">{{ __('Médiane') }}</dt><dd dir="ltr" class="font-semibold">{{ $f($s['median']) }}</dd></div>
          <div><dt class="text-xs text-ink/50">{{ __('3e quartile') }}</dt><dd dir="ltr">{{ $f($s['q3']) }}</dd></div>
        </dl>
      </div>
    @endforeach
  </div>
  @unless ($quartiles)<p class="mt-2 text-xs text-ink/50">{{ __('Les quartiles et les points d’attention apparaissent à partir de :n mutuelles comparées.', ['n' => \App\Services\NetworkAnalyticsService::MIN_QUARTILES]) }}</p>@endunless

  {{-- Lecture guidée --}}
  @if ($attention)
    <h2 class="mt-8 font-medium">{{ __('Points d’attention') }}</h2>
    <ul class="mt-2 space-y-2 text-sm">
      @foreach ($attention as $x)
        <li class="rounded-lg border border-ink/10 bg-white p-3"><b>{{ $x['name'] }}</b> :
          {{ collect($x['position'])->filter(fn ($p) => $p === 'watch')->keys()->map(fn ($k) => __(':ind de :v (médiane du réseau : :m)', ['ind' => $labels[$k], 'v' => $k === 'growth' ? $sgn($x[$k]) : $pct($x[$k]), 'm' => $k === 'growth' ? $sgn($r['stats'][$k]['median']) : $pct($r['stats'][$k]['median'])]))->implode(' ; ') }}.</li>
      @endforeach
    </ul>
    <p class="mt-1 text-xs text-ink/50">{{ __('Un point d’attention signale le quart le moins favorable du réseau : c’est une question à poser à la mutuelle, pas un jugement.') }}</p>
  @endif

  {{-- Comparaison par mutuelle --}}
  <h2 class="mt-8 font-medium">{{ __('Comparaison par mutuelle') }}</h2>
  <div class="mt-2 space-y-3">
    @forelse ($r['rows'] as $x)
      <div class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="min-w-0"><b>{{ $x['name'] }}</b>@if ($x['test']) <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('Mutuelle de test') }}</span>@endif</div>
          @if ($x['state'] === 'ok')<span class="text-xs text-ink/50">{{ __(':n adhérents couverts', ['n' => $n($x['covered'])]) }} · {{ $currencies[$x['currency_id']]->code ?? '' }}</span>@endif
        </div>
        @if ($x['state'] === 'below')
          <p class="mt-2 text-ink/50">{{ __('Moins de :n adhérents couverts : non comparée (taux trop instables sur un petit effectif).', ['n' => \App\Services\NetworkAnalyticsService::THRESHOLD]) }}</p>
        @elseif ($x['state'] === 'error')
          <p class="mt-2 text-clay">{{ __('Lecture impossible pour le moment (erreur enregistrée dans le journal technique).') }}</p>
        @else
          <div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($labels as $k => $l)
              <div class="min-w-0"><div class="text-xs text-ink/50">{{ $l }}</div>
                <div class="font-semibold"><span dir="ltr">{{ $k === 'growth' ? $sgn($x[$k]) : $pct($x[$k]) }}</span></div>
                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs {{ $tone[$x['position'][$k]] }}">{{ $positions[$x['position'][$k]] }}</span></div>
            @endforeach
          </div>
          @if ($r['inProgress'] && ($x['projection']['collected'] !== null || $x['projection']['renewal'] !== null))
            @php $cur = $currencies[$x['currency_id']] ?? null; @endphp
            <p class="mt-3 text-xs text-ink/60"><span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-800">{{ __('Estimation') }}</span>
              @if ($x['projection']['collected'] !== null) {{ __('encaissements de l’année : :v', ['v' => $cur ? $cur->format($x['projection']['collected']) : $x['projection']['collected']]) }}@endif
              @if ($x['projection']['renewal'] !== null) · {{ __('renouvellement au 31/12 : :v', ['v' => $pct($x['projection']['renewal'])]) }}@endif</p>
          @endif
        @endif
      </div>
    @empty
      <p class="rounded-lg border border-ink/10 bg-white px-4 py-10 text-center text-sm text-ink/45">{{ __('Aucune mutuelle agréée à comparer.') }}</p>
    @endforelse
  </div>

  <section class="mt-8 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <h2 class="font-medium">{{ __('Méthode') }}</h2>
    <ul class="mt-2 space-y-1 text-ink/70">
      <li>{{ __('Mutuelles agréées seulement, hors démonstrations et pages de membres ; la mutuelle de test est exclue sauf si vous l’incluez.') }}</li>
      <li>{{ __('Chaque chiffre est calculé dans la base de la mutuelle, avec les mêmes définitions que son tableau de pilotage et sa page « Renouvellement et fidélisation ».') }}</li>
      <li>{{ __('Seuil : une mutuelle de moins de :n adhérents couverts est comptée mais pas comparée.', ['n' => \App\Services\NetworkAnalyticsService::THRESHOLD]) }}</li>
      <li>{{ __('Médiane : la moitié des mutuelles est au-dessus, l’autre en dessous. Quartiles : un quart des mutuelles est en dessous du 1er, un quart au-dessus du 3e.') }}</li>
      <li>{{ __('Estimation des encaissements de l’année : encaissé à date × (encaissé de l’an dernier ÷ encaissé de l’an dernier à la même date). Elle suppose que la fin d’année suit le même rythme que l’an dernier ; ce n’est pas un chiffre réel.') }}</li>
      <li>{{ __('Estimation du renouvellement au 31/12 : taux à date + progression constatée l’an dernier entre la même date et le 31/12, bornée entre 0 et 100 %.') }}</li>
      <li>{{ __('Les montants restent dans leur devise : jamais additionnés entre devises ni convertis.') }}</li>
    </ul>
  </section>
</x-layouts.network>
