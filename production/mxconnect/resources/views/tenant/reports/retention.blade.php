{{-- Renouvellement et fidélisation (écosystème, phase 5, lot A1 — 2026-12-27). Effectifs seulement, aucune donnée de santé. --}}
@php
  $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', ' ') . ' %';
  $n = fn ($v) => number_format((int) $v, 0, ',', ' ');
  $c = $r['cur']; $p = $r['prev']; $y = $r['year'];
  $diff = function ($a, $b) {
      if ($a === null || $b === null) { return null; }
      $d = round($a - $b, 1);
      return ($d > 0 ? '+' : '') . number_format($d, 1, ',', ' ') . ' pt';
  };
  $canStatement = \App\Support\TenantAccess::can('contributions.member');
  $sel = 'mt-1 block w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  $loyaltyLabels = ['1' => __('1 année'), '2' => __('2 années'), '3' => __('3 années'), '4+' => __('4 années ou plus')];
  $loyaltyMax = max(1, ...array_values($r['loyalty']));
@endphp
<x-layouts.tenant title="{{ __('Renouvellement et fidélisation') }}">
  <x-tenant.hero icon="history" kicker="{{ __('Pilotage') }}" tone="brand">
    <x-slot:title>{{ __('Renouvellement et fidélisation') }}</x-slot:title>
    <x-slot:subtitle>{{ tenant('name') }} — {{ __('année :year, calculé au :date', ['year' => $y, 'date' => $r['cut']->format('d/m/Y')]) }}. {{ __('Comparaison avec :prev à date égale (au :date).', ['prev' => $y - 1, 'date' => $r['prevCut']->format('d/m/Y')]) }}</x-slot:subtitle>
    <x-slot:actions>
      <button type="button" onclick="window.print()" class="print:hidden rounded-md border border-ink/10 bg-white px-4 py-2 text-sm font-medium text-ink/70 hover:bg-mist">{{ __('Imprimer ou PDF') }}</button>
      <a href="{{ route('reports.retention.export', ['annee' => $y]) }}" class="print:hidden rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Exporter (Excel)') }}</a>
    </x-slot:actions>
  </x-tenant.hero>

  <form method="GET" class="print:hidden mt-5 flex flex-wrap items-end gap-3 rounded-lg border border-ink/10 bg-white p-4">
    <label class="text-xs text-ink/60">{{ __('Année étudiée') }}<select name="annee" class="{{ $sel }}">@foreach ($years as $yy)<option value="{{ $yy }}" @selected($yy === $y)>{{ $yy }}</option>@endforeach</select></label>
    <button class="rounded-md bg-navy px-4 py-2 text-sm font-medium text-white">{{ __('Afficher') }}</button>
    <a href="{{ route('reports.dashboard') }}" class="text-sm text-pine underline">{{ __('Tableau de bord de pilotage') }}</a>
  </form>

  @if ($c['base'] === 0 && $c['payers'] === 0)
    <p class="mt-6 rounded-lg border border-ink/10 bg-white px-4 py-8 text-center text-sm text-ink/60">{{ __('Aucun paiement de cotisation enregistré pour :year ni :prev : les indicateurs apparaîtront avec les premiers encaissements.', ['year' => $y, 'prev' => $y - 1]) }}</p>
  @endif

  <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <x-tenant.kpi label="{{ __('Taux de renouvellement') }}" :value="$pct($c['rate'])" icon="history" tone="brand"
      :hint="__(':renewed sur :base · :prev en :year (:diff)', ['renewed' => $n($c['renewed']), 'base' => $n($c['base']), 'prev' => $pct($p['rate']), 'year' => $y - 1, 'diff' => $diff($c['rate'], $p['rate']) ?? '—'])" />
    <x-tenant.kpi label="{{ __('Non renouvelés') }}" :value="$n($c['lapsed'])" icon="alert" tone="amber"
      :hint="__(':n en :year à la même date', ['n' => $n($p['lapsed']), 'year' => $y - 1])" />
    <x-tenant.kpi label="{{ __('Nouveaux cotisants') }}" :value="$n($c['new'])" icon="users" tone="leaf"
      :hint="__(':n en :year à la même date · retours : :r', ['n' => $n($p['new']), 'year' => $y - 1, 'r' => $n($c['returning'])])" />
    <x-tenant.kpi label="{{ __('Cotisants de l’année') }}" :value="$n($c['payers'])" icon="coins" tone="violet"
      :hint="__(':n en :year à la même date · adhésions enregistrées : :j', ['n' => $n($p['payers']), 'year' => $y - 1, 'j' => $n($r['joined']['cur'])])" />
  </div>

  <div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="min-w-0 rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold">{{ __('Renouvellement cumulé, mois par mois') }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Part des cotisants de l’année précédente ayant déjà payé à la fin de chaque mois.') }}</p>
      <div class="relative mt-3 overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="text-left text-ink/50"><tr><th class="py-1 pr-3 font-medium">{{ __('Mois') }}</th><th class="py-1 pr-3 font-medium">{{ $y }}</th><th class="py-1 pr-3 text-right font-medium">{{ $y - 1 }}</th></tr></thead>
          <tbody>
            @foreach ($r['monthly'] as $m)
              <tr>
                <td class="py-1 pr-3">{{ $m['label'] }}</td>
                <td class="py-1 pr-3">@if ($m['cur'] !== null)<div class="flex items-center gap-2"><div class="h-2 w-16 shrink-0 rounded-full bg-mist"><div class="h-2 rounded-full bg-pine" style="width:{{ min(100, (int) round($m['cur'])) }}%"></div></div><span class="whitespace-nowrap tabular-nums">{{ $pct($m['cur']) }}</span></div>@else<span class="text-ink/40">—</span>@endif</td>
                <td class="whitespace-nowrap py-1 pr-3 text-right tabular-nums text-ink/60">{{ $pct($m['prev']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

    <section class="min-w-0 rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold">{{ __('Fidélité des cotisants de :year', ['year' => $y]) }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Nombre d’années civiles, jusqu’à :year, avec au moins une cotisation payée.', ['year' => $y]) }}</p>
      <ul class="mt-3">
        @foreach ($r['loyalty'] as $k => $v)
          <li class="py-2"><div class="flex justify-between gap-2"><span>{{ $loyaltyLabels[$k] }}</span><span class="font-semibold tabular-nums">{{ $n($v) }}</span></div>
            <div class="mt-1 h-2 rounded-full bg-mist"><div class="h-2 rounded-full bg-navy" style="width:{{ (int) round($v * 100 / $loyaltyMax) }}%"></div></div></li>
        @endforeach
      </ul>
      <h2 class="mt-5 font-semibold">{{ __('Par formule') }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Formule sous laquelle le cotisant a payé en dernier en :prev.', ['prev' => $y - 1]) }}</p>
      @forelse ($r['by_formula'] as $f)
        <div class="flex justify-between gap-2 py-2"><span class="min-w-0">{{ $f['label'] }} <span class="text-xs text-ink/50">({{ __(':renewed sur :base', ['renewed' => $n($f['renewed']), 'base' => $n($f['base'])]) }})</span></span><span class="font-semibold tabular-nums">{{ $pct($f['rate']) }}</span></div>
      @empty
        <p class="mt-2 text-ink/55">{{ __('Aucun cotisant en :prev.', ['prev' => $y - 1]) }}</p>
      @endforelse
    </section>
  </div>

  <section class="mt-6 min-w-0 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <div class="flex flex-wrap justify-between gap-2">
      <h2 class="font-semibold">{{ __('Cotisants de :prev sans paiement en :year (:n)', ['prev' => $y - 1, 'year' => $y, 'n' => $n($c['lapsed'])]) }}</h2>
      @if ($c['lapsed'] > $limit)<span class="text-xs text-ink/50">{{ __('Les :limit premiers par ordre alphabétique ; liste complète dans l’export Excel.', ['limit' => $limit]) }}</span>@endif
    </div>
    <p class="mt-1 text-xs text-ink/55">{{ __('À contacter en priorité : rappel de cotisation, raison du départ. La date est celle du dernier paiement enregistré.') }}</p>
    @if ($lapsed->isEmpty())
      <p class="mt-3 text-ink/55">{{ __('Aucun cotisant non renouvelé.') }}</p>
    @else
      <ul class="mt-3 divide-y divide-ink/5">
        @foreach ($lapsed as $x)
          @php $mb = $x['member']; @endphp
          <li class="flex flex-wrap items-center justify-between gap-2 py-2">
            <span class="min-w-0"><span class="font-medium">{{ $mb->last_name }} {{ $mb->first_name }}</span> <span class="text-xs text-ink/50">{{ $mb->member_code }} · {{ $statuses[$mb->status?->value ?? ''] ?? '' }}</span></span>
            <span class="flex items-center gap-3 text-xs text-ink/60">{{ $x['last_paid'] ? __('dernier paiement le :date', ['date' => \Illuminate\Support\Carbon::parse($x['last_paid'])->format('d/m/Y')]) : '' }}
              @if ($canStatement)<a href="{{ route('contributions.member', $mb->id) }}" class="text-pine underline">{{ __('Relevé') }}</a>@endif</span>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <h2 class="font-semibold">{{ __('Définitions') }}</h2>
    <ul class="mt-2 space-y-1 text-ink/70">
      <li>{{ __('Les indicateurs reposent sur les paiements de cotisation enregistrés (date du paiement), hors paiements annulés et hors droit d’adhésion. Une adhésion n’a pas de date de fin : seul le paiement montre qu’elle est renouvelée.') }}</li>
      <li><b>{{ __('Cotisant d’une année') }}</b> : {{ __('adhérent ayant payé au moins une cotisation datée de cette année.') }}</li>
      <li><b>{{ __('Taux de renouvellement') }}</b> : {{ __('part des cotisants de l’année précédente qui ont de nouveau payé une cotisation cette année, jusqu’à la date de calcul.') }}</li>
      <li><b>{{ __('Non renouvelé') }}</b> : {{ __('cotisant de l’année précédente sans aucun paiement cette année à la date de calcul. En cours d’année, ce nombre baisse au fil des encaissements.') }}</li>
      <li><b>{{ __('Nouveau cotisant') }}</b> : {{ __('premier paiement de son histoire dans l’année. Retour : a payé cette année, pas l’année précédente, mais avant.') }}</li>
      <li><b>{{ __('À date égale') }}</b> : {{ __('l’année précédente est mesurée au même jour, pour comparer ce qui est comparable.') }}</li>
      <li><b>{{ __('Adhésions enregistrées') }}</b> : {{ __('adhérents dont la date d’adhésion tombe dans l’année, jusqu’à la date de calcul.') }}</li>
    </ul>
  </section>
</x-layouts.tenant>
