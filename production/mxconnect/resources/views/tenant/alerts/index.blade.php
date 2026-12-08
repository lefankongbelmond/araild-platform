{{-- Tableau des signaux anti-fraude (portail prestataire V2, fin de la phase 6 — VERSION 2027.01.11).
     Chiffres calculés sur les signaux réels de la période ; jamais montré à l'établissement. --}}
<x-layouts.tenant :title="__('Tableau des signaux')">
  @php
    $Svc = \App\Services\Tenant\SignalBoardService::class;
    $AlertM = \App\Models\Tenant\Alert::class;
    $t = $board['totals'];
    $statuses = array_map('__', $Svc::STATUSES);
    $decisions = array_map('__', $AlertM::DECISIONS);
    $canTreat = \App\Support\TenantAccess::can('alerts.clear');
    $tone = ['critical' => 'border-rose-200 bg-rose-50 text-rose-700', 'watch' => 'border-amber-200 bg-amber-50 text-amber-800', 'normal' => 'border-ink/15 bg-white text-ink/60'];
    $pct = fn (int $a, int $b) => $b > 0 ? number_format(100 * $a / $b, 1, ',', ' ') . ' %' : '—';
    $hours = $board['avg_hours'];
    $delay = $hours === null ? '—' : ($hours < 48 ? __(':n h', ['n' => number_format($hours, 1, ',', ' ')]) : __(':n j', ['n' => number_format($hours / 24, 1, ',', ' ')]));
    $bulk = $canTreat && $f['status'] === 'open' && $alerts->total() > 0;
  @endphp

  <x-tenant.hero icon="bell" :kicker="__('Contrôle et anti-fraude')" tone="red">
    <x-slot:title>{{ __('Tableau des signaux') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Signaux posés automatiquement à la saisie des prestations : montant supérieur au tarif, doublons, actes fréquents, pharmacie, urgences sans accord. Un signal n’est jamais un refus : il se vérifie, puis se classe « fondé » ou « non fondé » avec un motif. Il n’est jamais montré à l’établissement.') }}</x-slot:subtitle>
    <x-slot:actions>
      <a href="{{ route('alerts.export', $params) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a>
    </x-slot:actions>
  </x-tenant.hero>

  {{-- Filtres --}}
  <form method="GET" action="{{ route('alerts.index') }}" class="mt-4 rounded-lg border border-ink/10 bg-white p-4">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <label class="block min-w-0 text-xs text-ink/60">{{ __('Du') }}
        <input type="date" name="du" value="{{ $f['from']->toDateString() }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
      </label>
      <label class="block min-w-0 text-xs text-ink/60">{{ __('Au') }}
        <input type="date" name="au" value="{{ $f['to']->toDateString() }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
      </label>
      <label class="block min-w-0 text-xs text-ink/60">{{ __('Statut') }}
        <select name="statut" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
          @foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($f['status'] === $k)>{{ $v }}</option>@endforeach
        </select>
      </label>
      <label class="block min-w-0 text-xs text-ink/60">{{ __('Niveau') }}
        <select name="niveau" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
          <option value="">{{ __('Tous') }}</option>
          @foreach ($Svc::LEVELS as $lv)<option value="{{ $lv }}" @selected($f['level'] === $lv)>{{ __('mxconnect.alert.level_' . $lv) }}</option>@endforeach
        </select>
      </label>
      <label class="col-span-2 block min-w-0 text-xs text-ink/60">{{ __('Signal') }}
        <select name="signal" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
          <option value="">{{ __('Tous') }}</option>
          @foreach ($AlertM::CODES as $code)<option value="{{ $code }}" @selected($f['code'] === $code)>{{ __('mxconnect.alert.code_' . $code) }}</option>@endforeach
        </select>
      </label>
      <label class="col-span-2 block min-w-0 text-xs text-ink/60">{{ __('Établissement') }}
        <select name="etablissement" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm">
          <option value="">{{ __('Tous') }}</option>
          @foreach ($providers as $id => $name)<option value="{{ $id }}" @selected($f['provider'] === (int) $id)>{{ $name }}</option>@endforeach
        </select>
      </label>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
      <button class="rounded-md bg-navy px-4 py-2 text-sm font-semibold text-white">{{ __('Afficher') }}</button>
      <a href="{{ route('alerts.index') }}" class="text-sm text-ink/60 underline">{{ __('Réinitialiser') }}</a>
      <span class="text-xs text-ink/50">{{ __('Période limitée à :n jours.', ['n' => $Svc::MAX_DAYS]) }}</span>
    </div>
  </form>

  {{-- Chiffres clés de la période --}}
  <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi :label="__('À traiter')" :value="$t['open']" icon="alert" tone="red"
      :hint="$t['critical_open'] ? trans_choice(':count critique|:count critiques', $t['critical_open'], ['count' => $t['critical_open']]) : null" />
    <x-tenant.kpi :label="__('Fondés')" :value="$t['founded']" icon="shield" tone="amber" />
    <x-tenant.kpi :label="__('Non fondés')" :value="$t['unfounded']" icon="check" tone="leaf"
      :hint="$t['cleared_plain'] ? __(':n traités avant le tableau (sans décision)', ['n' => $t['cleared_plain']]) : null" />
    <x-tenant.kpi :label="__('Délai moyen de traitement')" :value="$delay" icon="history" tone="brand" />
  </div>

  <div class="mt-4 grid gap-4 lg:grid-cols-2">
    {{-- Par type de signal --}}
    <section class="min-w-0 rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Par type de signal') }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Tous statuts confondus, sur la période et les filtres choisis.') }}</p>
      @if ($board['by_code'] === [])
        <p class="mt-4 text-sm text-ink/55">{{ __('Aucun signal sur la période.') }}</p>
      @else
        <ul class="mt-3 divide-y divide-ink/5 text-sm">
          @foreach ($board['by_code'] as $r)
            <li class="py-2">
              <div class="flex items-start justify-between gap-3">
                <a href="{{ route('alerts.index', $svc->params($f, ['signal' => $r['code'], 'statut' => 'all'])) }}" class="min-w-0 text-navy hover:underline">{{ __('mxconnect.alert.code_' . $r['code']) }}</a>
                <b class="tabular-nums">{{ $r['total'] }}</b>
              </div>
              <div class="mt-0.5 text-xs text-ink/55">{{ __('à traiter :open · fondés :founded · non fondés :unfounded', ['open' => $r['open'], 'founded' => $r['founded'], 'unfounded' => $r['unfounded']]) }}</div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    {{-- Par établissement --}}
    <section class="min-w-0 rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Par établissement') }}</h2>
      <p class="mt-1 text-xs text-ink/55">{{ __('Part des prestations enregistrées sur la période qui ont reçu au moins un signal. Un taux élevé appelle une vérification, pas une conclusion.') }}</p>
      @if ($board['by_provider'] === [])
        <p class="mt-4 text-sm text-ink/55">{{ __('Aucun signal sur la période.') }}</p>
      @else
        <ul class="mt-3 divide-y divide-ink/5 text-sm">
          @foreach ($board['by_provider'] as $r)
            <li class="py-2">
              <div class="flex items-start justify-between gap-3">
                <a href="{{ route('alerts.index', $svc->params($f, ['etablissement' => $r['id'], 'statut' => 'all'])) }}" class="min-w-0 text-navy hover:underline">{{ $r['name'] }}</a>
                <b class="tabular-nums">{{ $pct($r['flagged'], $r['volume']) }}</b>
              </div>
              <div class="mt-0.5 text-xs text-ink/55">
                {{ __(':flagged prestations signalées sur :volume enregistrées', ['flagged' => $r['flagged'], 'volume' => $r['volume']]) }}
                · {{ trans_choice(':count signal|:count signaux', $r['signals'], ['count' => $r['signals']]) }}
                · {{ __('à traiter :open · fondés :founded', ['open' => $r['open'], 'founded' => $r['founded']]) }}
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>

  {{-- Liste --}}
  <section class="mt-4 rounded-lg border border-ink/10 bg-white p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-semibold text-navy">{{ $statuses[$f['status']] }} <span class="text-sm font-normal text-ink/55">({{ $alerts->total() }})</span></h2>
      <div class="flex flex-wrap gap-1.5">
        @foreach ($statuses as $k => $v)
          <a href="{{ route('alerts.index', $svc->params($f, ['statut' => $k === 'open' ? null : $k])) }}" class="{{ $f['status'] === $k ? 'rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white' : 'rounded-full border border-ink/15 bg-white px-3 py-1 text-xs text-ink/70 hover:bg-mist' }}">{{ $v }}</a>
        @endforeach
      </div>
    </div>

    @if ($alerts->isEmpty())
      <p class="mt-4 text-sm text-ink/55">{{ __('Aucun signal ne correspond à ces critères.') }}</p>
    @else
      <ul class="mt-3 divide-y divide-ink/5 text-sm">
        @foreach ($alerts as $a)
          @php
            $p = $a->prestation;
            $mine = $p && $p->captured_by && (int) $p->captured_by === (int) $me;
          @endphp
          <li class="flex items-start gap-3 py-3" id="signal-{{ $a->id }}">
            @if ($bulk)
              <input type="checkbox" name="alerts[]" value="{{ $a->id }}" form="mx-bulk" @disabled($mine) class="mt-1" aria-label="{{ __('Choisir le signal n° :n', ['n' => $a->id]) }}">
            @endif
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border px-2 py-0.5 text-[11px] {{ $tone[$a->level] ?? $tone['normal'] }}">{{ __('mxconnect.alert.level_' . $a->level) }}</span>
                <b class="min-w-0 text-navy">{{ __('mxconnect.alert.code_' . $a->codeKey()) }}</b>
                <span class="text-xs text-ink/50">{{ $a->created_at?->format('d/m/Y H:i') }}</span>
              </div>
              <div class="mt-1 text-xs text-ink/60">
                {{ $p ? ($names[(int) $p->provider_id] ?? '#' . $p->provider_id) : __('Prestation supprimée') }}
                @if ($p)
                  · {{ __('soins du :date', ['date' => \Illuminate\Support\Carbon::parse($p->care_date)->format('d/m/Y')]) }}
                  · {{ $currency->format((int) $p->total_minor) }}
                  · {{ __('mxconnect.prestation.status_' . $p->status) }}
                  @if ($health && $p->actType) · {{ $p->actType->label }}@endif
                  @if ($canClaim && $p->care_claim_id && ! $p->trashed()) · <a href="{{ route('claims.show', $p->care_claim_id) }}" class="text-navy underline">{{ __('Ouvrir le recours') }}</a>@endif
                @endif
              </div>

              @if ($a->status === 'cleared')
                <div class="mt-2 rounded-md bg-mist px-3 py-2 text-xs text-ink/70">
                  <b>{{ $a->decision ? ($decisions[$a->decision] ?? $a->decision) : __('Traité') }}</b>
                  · {{ __('par :name le :date', ['name' => $users[$a->cleared_by] ?? '—', 'date' => ($a->cleared_at ?? $a->updated_at)?->format('d/m/Y H:i')]) }}
                  @if ($a->decision_note)<div class="mt-1" style="white-space:pre-line">{{ $a->decision_note }}</div>@endif
                </div>
              @elseif ($canTreat)
                @if ($mine)
                  <p class="mt-2 text-xs text-ink/55">{{ __('Vous avez saisi cette prestation : une autre personne de l’équipe traite ce signal.') }}</p>
                @else
                  <details class="mt-2">
                    <summary class="cursor-pointer text-xs font-semibold text-navy">{{ __('Traiter ce signal') }}</summary>
                    <form method="POST" action="{{ route('alerts.clear', $a) }}" class="mt-2 space-y-2">@csrf
                      <div class="flex flex-wrap gap-3 text-xs">
                        @foreach ($decisions as $k => $v)
                          <label class="flex items-center gap-1.5"><input type="radio" name="decision" value="{{ $k }}" required> {{ $v }}</label>
                        @endforeach
                      </div>
                      <textarea name="note" rows="2" minlength="5" maxlength="1000" required placeholder="{{ __('Motif : vérification faite, pièce consultée, échange avec l’établissement…') }}" class="w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm"></textarea>
                      <button class="rounded-md bg-navy px-3 py-1.5 text-xs font-semibold text-white">{{ __('Enregistrer la décision') }}</button>
                    </form>
                  </details>
                @endif
              @endif
            </div>
          </li>
        @endforeach
      </ul>
      <div class="mt-4">{{ $alerts->links() }}</div>

      @if ($bulk)
        <form method="POST" action="{{ route('alerts.bulk') }}" id="mx-bulk" class="mt-4 rounded-md border border-ink/10 bg-mist p-3">@csrf
          <p class="text-xs font-semibold text-navy">{{ __('Traiter les signaux cochés sur cette page') }}</p>
          <div class="mt-2 flex flex-wrap gap-3 text-xs">
            @foreach ($decisions as $k => $v)
              <label class="flex items-center gap-1.5"><input type="radio" name="decision" value="{{ $k }}" required> {{ $v }}</label>
            @endforeach
          </div>
          <textarea name="note" rows="2" minlength="5" maxlength="1000" required placeholder="{{ __('Motif commun à tous les signaux cochés') }}" class="mt-2 w-full rounded-md border border-ink/15 bg-white px-2 py-1.5 text-sm"></textarea>
          <button class="mt-2 rounded-md border border-ink/15 bg-white px-3 py-1.5 text-xs font-semibold">{{ __('Traiter la sélection') }}</button>
        </form>
      @endif
    @endif
  </section>
</x-layouts.tenant>
