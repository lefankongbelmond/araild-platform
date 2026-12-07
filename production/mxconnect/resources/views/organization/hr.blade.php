{{-- Tableau de bord RH de l'entreprise (lot E3, 2026-12-22) : chiffres réels, aucune donnée de santé. --}}
@php
  use App\Services\Organization\EmployerIndicatorsService as E;
  $t = $d['totals'];
  [$dec, $th] = \App\Support\Locales::separators();
  $n = fn ($v) => number_format((int) $v, 0, $dec, $th);
  $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, $dec, $th) . ' %';
  $month = fn ($ym) => ucfirst(\Illuminate\Support\Carbon::createFromFormat('Y-m-d', $ym . '-01')->translatedFormat('M Y'));
  $sel = 'h-10 rounded-xl border border-ink/10 bg-white px-3 text-sm';
  $w = $t['workers'];
@endphp
<x-layouts.organization title="{{ __('Tableau de bord RH') }}">
  <x-tenant.hero icon="pie" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Tableau de bord RH') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Vos salariés couverts, les parts de cotisation et les appels de vos mutuelles partenaires. Chiffres réels lus dans chaque mutuelle ; aucune donnée de santé (ni soins ni remboursements des salariés).') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" action="{{ route('org.hr') }}" class="flex flex-wrap items-end gap-2">
      <label class="text-sm">{{ __('Année') }}
        <select name="annee" class="mt-1 block {{ $sel }}" onchange="this.form.submit()">@foreach ($years as $y)<option value="{{ $y }}" @selected($y === $d['year'])>{{ $y }}</option>@endforeach</select></label>
      <noscript><button class="h-10 rounded-xl bg-pine px-4 text-sm font-semibold text-white">{{ __('Afficher') }}</button></noscript>
    </form>
    <div class="flex flex-wrap gap-2">
      <a href="{{ route('org.hr.export', ['annee' => $d['year']]) }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-ink/10 bg-white px-4 text-sm font-semibold text-ink/80 hover:bg-mist"><x-tenant.icon name="download" :size="16"/> {{ __('Excel') }}</a>
      <a href="{{ route('org.hr.export', ['annee' => $d['year'], 'format' => 'csv']) }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-ink/10 bg-white px-4 text-sm font-semibold text-ink/80 hover:bg-mist"><x-tenant.icon name="download" :size="16"/> {{ __('CSV') }}</a>
    </div>
  </div>
  <p class="mt-2 text-xs text-ink/50">{{ __('Situation des salariés à ce jour ; appels dont la période commence en :year. Chiffres actualisés toutes les 2 minutes (calcul du :at).', ['year' => $d['year'], 'at' => $d['computed_at']]) }}</p>

  @if ($t['mutuals'] === 0)
    <x-tenant.panel class="mt-6 p-6">
      <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Aucune mutuelle partenaire pour l’instant') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Le tableau de bord se remplit dès qu’une mutuelle a accepté le partenariat et enregistré votre contrat collectif.') }}</p>
    </x-tenant.panel>
  @else
    @if ($t['errors'])<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ trans_choice(':count mutuelle n’a pas pu être lue pour le moment : elle n’est pas comptée.|:count mutuelles n’ont pas pu être lues pour le moment : elles ne sont pas comptées.', $t['errors'], ['count' => $t['errors']]) }}</div>@endif

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
      <x-tenant.kpi label="{{ __('Salariés couverts') }}" :value="$n($w['covered'])" icon="check" tone="leaf" hint="{{ __('sur :n salarié(s) rattaché(s)', ['n' => $n($w['active'])]) }}"/>
      <x-tenant.kpi label="{{ __('Couverture suspendue') }}" :value="$n($w['suspended'])" icon="alert" tone="amber" hint="{{ __('Cotisations en retard ou adhésion suspendue') }}"/>
      <x-tenant.kpi label="{{ __('Non couverts') }}" :value="$n($w['not_covered'])" icon="users" tone="red" hint="{{ __('Sans souscription en vigueur sur la formule du contrat') }}"/>
      <x-tenant.kpi label="{{ __('Demandes en attente') }}" :value="$n($t['requests']['pending'])" icon="inbox" tone="violet" hint="{{ __(':a appliquées, :b refusées en :year', ['a' => $n($t['requests']['applied']), 'b' => $n($t['requests']['rejected']), 'year' => $d['year']]) }}"/>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
      <x-tenant.kpi label="{{ __('Contrats en vigueur') }}" :value="$n($t['contracts']['active'])" icon="library" tone="brand" hint="{{ __(':n suspendu(s)', ['n' => $n($t['contracts']['suspended'])]) }}"/>
      <x-tenant.kpi label="{{ __('Mutuelles partenaires') }}" :value="$n($t['mutuals'])" icon="library" tone="teal"/>
      <x-tenant.kpi label="{{ __('Entrées dans l’année') }}" :value="$n($w['joined'])" icon="user-plus" tone="leaf"/>
      <x-tenant.kpi label="{{ __('Sorties dans l’année') }}" :value="$n($w['left'])" icon="history" tone="amber"/>
    </div>

    @foreach ($t['by_currency'] as $cid => $b)
      @php $c = $currencies[$cid] ?? null; $fmt = fn ($v) => $c ? $c->format((int) $v) : $n($v); @endphp
      <x-tenant.panel class="mt-6" :title="$c ? __('Montants en :currency', ['currency' => $c->code]) : __('Montants')" icon="coins">
        <div class="grid gap-3 px-5 pb-5 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
          @foreach ([
            [__('Cotisations par échéance'), $fmt($b['shares']['contribution']), __('Salariés rattachés, contrats non terminés')],
            [__('Part patronale'), $fmt($b['shares']['employer']), __('Par échéance, selon le pourcentage du contrat')],
            [__('Part salariale'), $fmt($b['shares']['worker']), __('Par échéance')],
            [__('Appels de l’année'), $n($b['calls']['count']), __('Appels non annulés')],
            [__('Montant appelé'), $fmt($b['calls']['called']), __('Total des appels de l’année')],
            [__('Réglé'), $fmt($b['calls']['paid']), __('Taux de règlement : :p', ['p' => $pct(E::rate($b['calls']['paid'], $b['calls']['called']))])],
            [__('Reste à régler'), $fmt($b['calls']['rest']), __('Appels de l’année')],
            [__('Appels en retard'), $n($b['calls']['overdue']), __('Reste en retard : :a', ['a' => $fmt($b['calls']['overdue_rest'])])],
          ] as [$label, $value, $hint])
            <div class="rounded-xl bg-paper p-3"><div class="text-lg font-extrabold tabular-nums text-[#0B1F3A]">{{ $value }}</div>
              <div class="text-xs font-medium text-ink/60">{{ $label }}</div><div class="text-[11px] text-ink/40">{{ $hint }}</div></div>
          @endforeach
        </div>
        @if ($c && $b['calls']['count'] > 0)
          @php $months = []; foreach ($b['monthly'] as $ym => $v) { $months[$ym] = ['label' => $month($ym), 'called' => $v['called'], 'paid' => $v['paid']]; } @endphp
          <div class="border-t border-ink/5 px-5 py-4 sm:px-6">
            <h3 class="text-sm font-semibold text-[#0B1F3A]">{{ __('Appelé et réglé par mois d’échéance') }}</h3>
            <x-tenant.month-chart class="mt-2" :months="$months" :currency="$c"
              :series="['called' => [__('Montant appelé'), '#0A5FB5'], 'paid' => [__('Réglé'), '#4F992F']]" />
            <div class="relative mt-3 overflow-x-auto">
              <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-ink/50"><th class="py-1 pr-3">{{ __('Mois') }}</th><th class="py-1 pr-3 text-right">{{ __('Montant appelé') }}</th><th class="py-1 text-right">{{ __('Réglé') }}</th></tr></thead>
                <tbody>@foreach ($months as $m)<tr class="border-t border-ink/5"><td class="py-1 pr-3 whitespace-nowrap">{{ $m['label'] }}</td><td class="py-1 pr-3 text-right tabular-nums whitespace-nowrap">{{ $c->format($m['called']) }}</td><td class="py-1 text-right tabular-nums whitespace-nowrap">{{ $c->format($m['paid']) }}</td></tr>@endforeach</tbody>
              </table>
            </div>
          </div>
        @endif
      </x-tenant.panel>
    @endforeach

    <x-tenant.panel class="mt-6" :title="__('Par mutuelle (:count)', ['count' => count($d['rows'])])" icon="library">
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($d['rows'] as $r)
          @php $c = $currencies[$r['currency_id']] ?? null; $fmt = fn ($v) => $c ? $c->format((int) $v) : $n($v); @endphp
          <li class="py-3 text-sm">
            <b class="min-w-0">{{ $r['name'] }}</b>
            @if ($r['state'] === 'error')
              <p class="mt-1 text-xs text-amber-700">{{ __('Données momentanément indisponibles') }}</p>
            @else
              <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-2 text-xs sm:grid-cols-3 lg:grid-cols-6">
                <div><dt class="text-ink/50">{{ __('Contrats en vigueur') }}</dt><dd class="font-semibold tabular-nums">{{ $n($r['contracts']['active']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Salariés couverts') }}</dt><dd class="font-semibold tabular-nums">{{ $n($r['workers']['covered']) }} / {{ $n($r['workers']['active']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Part patronale') }}</dt><dd class="font-semibold tabular-nums">{{ $fmt($r['shares']['employer']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Montant appelé') }}</dt><dd class="font-semibold tabular-nums">{{ $fmt($r['calls']['called']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Reste à régler') }}</dt><dd class="font-semibold tabular-nums">{{ $fmt($r['calls']['rest']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Demandes en attente') }}</dt><dd class="font-semibold tabular-nums">{{ $n($r['requests']['pending']) }}</dd></div>
              </dl>
            @endif
          </li>
        @endforeach
      </ul>
      <p class="border-t border-ink/5 px-5 py-3 text-xs text-ink/50 sm:px-6">{{ __('Le détail par salarié et par appel se trouve dans « Contrats et salariés ». Les montants de devises différentes ne sont jamais additionnés.') }}</p>
    </x-tenant.panel>
  @endif
</x-layouts.organization>
