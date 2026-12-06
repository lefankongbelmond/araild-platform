@php
  use App\Services\Organization\FederationIndicatorsService as F;
  $t = $d['totals'];
  [$dec, $th] = \App\Support\Locales::separators();
  $n = fn ($v) => number_format((int) $v, 0, $dec, $th);
  $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, $dec, $th) . ' %';
  $date = fn ($s) => \Illuminate\Support\Carbon::parse($s)->format('d/m/Y');
  $month = fn ($ym) => ucfirst(\Illuminate\Support\Carbon::createFromFormat('Y-m-d', $ym . '-01')->translatedFormat('M Y'));
  $sel = 'h-10 rounded-xl border border-ink/10 bg-white px-3 text-sm';
@endphp
<x-layouts.organization title="{{ __('Indicateurs du réseau') }}">
  <x-tenant.hero icon="pie" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Indicateurs du réseau') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Chiffres agrégés de vos mutuelles affiliées, calculés dans chaque mutuelle avec les mêmes définitions que son tableau de pilotage. Aucune donnée individuelle d’adhérent ni de santé.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
    <form method="GET" action="{{ route('org.indicators') }}" class="flex flex-wrap items-end gap-2">
      <label class="text-sm">{{ __('Année') }}
        <select name="annee" class="mt-1 block {{ $sel }}" onchange="this.form.submit()">@foreach ($years as $y)<option value="{{ $y }}" @selected($y === $d['year'])>{{ $y }}</option>@endforeach</select></label>
      <noscript><button class="h-10 rounded-xl bg-pine px-4 text-sm font-semibold text-white">{{ __('Afficher') }}</button></noscript>
    </form>
    <div class="flex flex-wrap gap-2">
      <a href="{{ route('org.indicators.export', ['annee' => $d['year']]) }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-ink/10 bg-white px-4 text-sm font-semibold text-ink/80 hover:bg-mist"><x-tenant.icon name="download" :size="16"/> {{ __('Excel') }}</a>
      <a href="{{ route('org.indicators.export', ['annee' => $d['year'], 'format' => 'csv']) }}" class="inline-flex h-10 items-center gap-2 rounded-xl border border-ink/10 bg-white px-4 text-sm font-semibold text-ink/80 hover:bg-mist"><x-tenant.icon name="download" :size="16"/> {{ __('CSV') }}</a>
    </div>
  </div>
  <p class="mt-2 text-xs text-ink/50">{{ __('Période : du :from au :to. Chiffres actualisés toutes les 5 minutes (calcul du :at).', ['from' => $date($d['from']), 'to' => $date($d['to']), 'at' => \Illuminate\Support\Carbon::parse($d['computed_at'])->format('d/m/Y H:i')]) }}</p>

  @if ($t['mutuals'] === 0)
    <x-tenant.panel class="mt-6 p-6">
      <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Aucune mutuelle affiliée pour l’instant') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Les indicateurs apparaissent dès qu’une mutuelle a accepté l’affiliation à votre fédération.') }}</p>
    </x-tenant.panel>
  @else
    @if ($t['errors'])<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ trans_choice(':count mutuelle n’a pas pu être lue pour le moment : elle n’est pas comptée.|:count mutuelles n’ont pas pu être lues pour le moment : elles ne sont pas comptées.', $t['errors'], ['count' => $t['errors']]) }}</div>@endif
    @if ($t['masked'])<div class="mt-4 rounded-xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-700">{{ trans_choice(':count mutuelle compte moins de :n adhérents : par confidentialité, ses chiffres ne sont ni affichés ni comptés dans les totaux.|:count mutuelles comptent moins de :n adhérents : par confidentialité, leurs chiffres ne sont ni affichés ni comptés dans les totaux.', $t['masked'], ['count' => $t['masked'], 'n' => $threshold]) }}</div>@endif

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
      <x-tenant.kpi label="{{ __('Mutuelles comptées') }}" :value="$n($t['shown']) . ' / ' . $n($t['mutuals'])" icon="library" tone="leaf" hint="{{ __('Affiliations en vigueur') }}"/>
      <x-tenant.kpi label="{{ __('Adhérents couverts') }}" :value="$n($t['members']['covered'])" icon="users" tone="brand" hint="{{ __('dont :n suspendus', ['n' => $n($t['members']['suspended'])]) }}"/>
      <x-tenant.kpi label="{{ __('Bénéficiaires couverts') }}" :value="$n($t['members']['beneficiaries'])" icon="heart" tone="teal" hint="{{ __('Adhérents et ayants droit') }}"/>
      <x-tenant.kpi label="{{ __('Prestations validées') }}" :value="$n($t['prestations_count']['validated'])" icon="clipboard" tone="violet" hint="{{ __(':n en attente', ['n' => $n($t['prestations_count']['pending'])]) }}"/>
    </div>

    @foreach ($t['by_currency'] as $cid => $b)
      @php $c = $currencies[$cid] ?? null; $fmt = fn ($v) => $c ? $c->format((int) $v) : $n($v); @endphp
      <x-tenant.panel class="mt-6" :title="$c ? __('Montants en :currency (:count mutuelle(s))', ['currency' => $c->code, 'count' => $b['mutuals']]) : __('Montants')" icon="coins">
        <div class="grid gap-3 px-5 pb-5 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
          @foreach ([
            [__('Cotisations attendues'), $fmt($b['expected']), __('Échéances de la période')],
            [__('Taux de recouvrement'), $pct(F::rate($b['paid_on_expected'], $b['expected'])), __('Part des échéances de la période déjà réglée')],
            [__('Cotisations encaissées'), $fmt($b['collected']), __('Paiements reçus dans la période')],
            [__('Arriérés'), $fmt($b['overdue']), __('Échéances échues non réglées')],
            [__('Montant facturé'), $fmt($b['billed']), __('Soins de la période, hors rejets')],
            [__('Pris en charge par les mutuelles'), $fmt($b['covered']), __('Prestations validées')],
            [__('Tickets modérateurs'), $fmt($b['copay']), __('Part restant aux bénéficiaires')],
            [__('Sinistralité'), $pct(F::rate($b['covered'], $b['collected'])), __('Pris en charge ÷ cotisations encaissées')],
          ] as [$label, $value, $hint])
            <div class="rounded-xl bg-paper p-3"><div class="text-lg font-extrabold tabular-nums text-[#0B1F3A]">{{ $value }}</div>
              <div class="text-xs font-medium text-ink/60">{{ $label }}</div><div class="text-[11px] text-ink/40">{{ $hint }}</div></div>
          @endforeach
        </div>
        @if ($c && count($b['monthly']))
          @php $months = []; foreach ($b['monthly'] as $ym => $v) { $months[$ym] = ['label' => $month($ym), 'collected' => $v['collected'], 'mutual' => $v['mutual']]; } @endphp
          <div class="border-t border-ink/5 px-5 py-4 sm:px-6">
            <h3 class="text-sm font-semibold text-[#0B1F3A]">{{ __('Évolution mensuelle') }}</h3>
            <x-tenant.month-chart class="mt-2" :months="$months" :currency="$c"
              :series="['collected' => [__('Cotisations encaissées'), '#0A5FB5'], 'mutual' => [__('Pris en charge par les mutuelles'), '#D97706']]" />
            <div class="relative mt-3 overflow-x-auto">
              <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-ink/50"><th class="py-1 pr-3">{{ __('Mois') }}</th><th class="py-1 pr-3 text-right">{{ __('Cotisations encaissées') }}</th><th class="py-1 text-right">{{ __('Pris en charge par les mutuelles') }}</th></tr></thead>
                <tbody>@foreach ($months as $m)<tr class="border-t border-ink/5"><td class="py-1 pr-3 whitespace-nowrap">{{ $m['label'] }}</td><td class="py-1 pr-3 text-right tabular-nums whitespace-nowrap">{{ $c->format($m['collected']) }}</td><td class="py-1 text-right tabular-nums whitespace-nowrap">{{ $c->format($m['mutual']) }}</td></tr>@endforeach</tbody>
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
            <div class="flex flex-wrap items-center justify-between gap-2"><b class="min-w-0">{{ $r['name'] }}</b>
              @if ($r['suspended'])<span class="text-xs text-clay">{{ __('Mutuelle suspendue sur la plateforme') }}</span>@endif</div>
            @if ($r['state'] === 'masked')
              <p class="mt-1 text-xs text-ink/55">{{ __('Moins de :n adhérents : chiffres masqués', ['n' => $threshold]) }}</p>
            @elseif ($r['state'] === 'error')
              <p class="mt-1 text-xs text-amber-700">{{ __('Données momentanément indisponibles') }}</p>
            @else
              <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-2 text-xs sm:grid-cols-3 lg:grid-cols-6">
                <div><dt class="text-ink/50">{{ __('Adhérents couverts') }}</dt><dd class="font-semibold tabular-nums">{{ $n($r['members']['covered']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Bénéficiaires couverts') }}</dt><dd class="font-semibold tabular-nums">{{ $n($r['members']['beneficiaries']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Taux de recouvrement') }}</dt><dd class="font-semibold tabular-nums">{{ $pct(F::rate($r['contributions']['paid_on_expected'], $r['contributions']['expected'])) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Cotisations encaissées') }}</dt><dd class="font-semibold tabular-nums">{{ $fmt($r['contributions']['collected']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Pris en charge') }}</dt><dd class="font-semibold tabular-nums">{{ $fmt($r['prestations']['covered']) }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Sinistralité') }}</dt><dd class="font-semibold tabular-nums">{{ $pct(F::rate($r['prestations']['covered'], $r['contributions']['collected'])) }}</dd></div>
              </dl>
            @endif
          </li>
        @endforeach
      </ul>
    </x-tenant.panel>
  @endif
</x-layouts.organization>
