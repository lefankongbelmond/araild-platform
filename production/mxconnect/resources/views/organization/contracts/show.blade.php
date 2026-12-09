@php
  $c = $d['contract']; $cur = $d['currency']; $t = $d['totals'];
  $fmt = fn ($v) => $cur ? $cur->format((int) $v) : number_format((int) $v, 0, ',', ' ');
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  $cov = ['covered' => [__('Couvert'), 'bg-leaf-50 text-leaf-700'], 'suspended' => [__('Couverture suspendue'), 'bg-amber-50 text-amber-700'], 'not_covered' => [__('Non couvert'), 'bg-mist text-ink/60']];
  $rtones = ['pending' => 'bg-amber-50 text-amber-700', 'applied' => 'bg-leaf-50 text-leaf-700', 'rejected' => 'bg-clay/10 text-clay', 'withdrawn' => 'bg-mist text-ink/60'];
  $pendingWorkers = collect($d['requests'])->where('status', 'pending')->where('kind', 'remove')->pluck('number')->all();
  $open = $c['status'] === 'active';
@endphp
<x-layouts.organization title="{{ $c['reference'] }}">
  <p><a href="{{ route('org.contracts') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Contrats et salariés') }}</a></p>
  <x-tenant.hero icon="library" kicker="{{ $c['reference'] }}" tone="teal">
    <x-slot:title>{{ $d['mutual']['name'] }}</x-slot:title>
    <x-slot:subtitle>{{ __('Formule :f · part patronale :p % · depuis le :date', ['f' => $c['formula'], 'p' => $c['pct'], 'date' => $c['starts_on']]) }} · {{ $c['status_label'] }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi label="{{ __('Salariés couverts') }}" :value="collect($d['workers'])->where('coverage', 'covered')->count()" icon="users" tone="brand" hint="{{ __('sur :n salarié(s) rattaché(s)', ['n' => count($d['workers'])]) }}"/>
    <x-tenant.kpi label="{{ __('Cotisations par échéance') }}" :value="$fmt($t['contribution'])" icon="coins" tone="teal"/>
    <x-tenant.kpi label="{{ __('Part patronale') }}" :value="$fmt($t['employer'])" icon="library" tone="leaf" hint="{{ __(':p % de chaque cotisation', ['p' => $c['pct']]) }}"/>
    <x-tenant.kpi label="{{ __('Part salariale') }}" :value="$fmt($t['worker'])" icon="user-plus" tone="violet"/>
  </div>

  <x-tenant.panel class="mt-6" :title="__('Salariés (:count)', ['count' => count($d['workers'])])" icon="users">
    @if (empty($d['workers']))
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun salarié rattaché pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($d['workers'] as $w)
          <li class="py-3 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0"><b>{{ $w['name'] }}</b><span class="block text-xs text-ink/55">{{ __('Matricule :n', ['n' => $w['number']]) }} · {{ __('depuis le :date', ['date' => $w['joined_on']]) }}</span></div>
              <div class="text-right text-xs">
                <span class="rounded-full px-2 py-0.5 {{ $cov[$w['coverage']][1] }}">{{ $cov[$w['coverage']][0] }}</span>
                <div class="mt-1 text-ink/60">{{ __('employeur :a · salarié :b', ['a' => $fmt($w['employer']), 'b' => $fmt($w['worker'])]) }}</div>
              </div>
            </div>
            @if ($canRequest && $open && ! in_array($w['number'], $pendingWorkers, true))
              <details class="mt-1">
                <summary class="cursor-pointer text-xs text-ink/55">{{ __('Demander le retrait') }}</summary>
                <form method="POST" action="{{ route('org.contracts.request', [$d['mutual']['id'], $c['id']]) }}" class="mt-2 grid gap-2 sm:grid-cols-3">@csrf
                  <input type="hidden" name="kind" value="remove"><input type="hidden" name="worker_id" value="{{ $w['id'] }}">
                  <label class="block text-xs">{{ __('Date de sortie') }}<input type="date" name="effective_on" value="{{ today()->toDateString() }}" class="{{ $f }}"></label>
                  <label class="block text-xs sm:col-span-2">{{ __('Motif') }}<input name="note" required minlength="5" maxlength="1000" class="{{ $f }}"></label>
                  <div><button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Envoyer la demande') }}</button></div>
                </form>
              </details>
            @endif
          </li>
        @endforeach
      </ul>
      <p class="border-t border-ink/5 px-5 py-3 text-xs text-ink/50 sm:px-6">{{ __('Le statut de couverture est indiqué sans motif. Aucune information de santé n’est transmise à l’entreprise.') }}</p>
    @endif
  </x-tenant.panel>

  @php $ctones = ['issued' => 'bg-amber-50 text-amber-700', 'partial' => 'bg-brand-50 text-brand-700', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/60']; @endphp
  <x-tenant.panel class="mt-6" :title="__('Appels de cotisation')" icon="coins">
    @if (empty($d['calls']))
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun appel de cotisation pour l’instant. La mutuelle vous adresse ici ses appels groupés.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($d['calls'] as $x)
          <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
            <a href="{{ route('org.contracts.call', [$d['mutual']['id'], $c['id'], $x['id']]) }}" class="min-w-0 hover:underline"><span class="font-mono text-xs">{{ $x['reference'] }}</span>
              · {{ __('échéances du :a au :b', ['a' => $x['from'], 'b' => $x['to']]) }}
              <span class="block text-xs text-ink/55">{{ __('Appelé :a · réglé :b', ['a' => $fmt($x['called']), 'b' => $fmt($x['paid'])]) }}@if ($x['pay_by']) · {{ __('à régler avant le :date', ['date' => $x['pay_by']]) }}@endif</span></a>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $ctones[$x['state']] ?? 'bg-mist' }}">{{ $x['state_label'] }}</span>
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>

  @if ($canRequest && $open)
    <x-tenant.panel class="mt-6" :title="__('Demander l’ajout d’un salarié')" icon="user-plus">
      <form method="POST" action="{{ route('org.contracts.request', [$d['mutual']['id'], $c['id']]) }}" class="grid gap-3 p-5 sm:grid-cols-2 sm:px-6 lg:grid-cols-3">@csrf
        <input type="hidden" name="kind" value="add">
        <label class="block text-sm font-medium">{{ __('Matricule') }}<input name="employee_number" required maxlength="40" value="{{ old('employee_number') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Date de naissance') }}<input type="date" name="birth_date" required value="{{ old('birth_date') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Sexe') }}<select name="sex" required class="{{ $f }}"><option value="F" @selected(old('sex') === 'F')>{{ __('Féminin') }}</option><option value="M" @selected(old('sex') === 'M')>{{ __('Masculin') }}</option></select></label>
        <label class="block text-sm font-medium">{{ __('Téléphone') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="phone" maxlength="20" value="{{ old('phone') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Date d’entrée souhaitée') }}<input type="date" name="effective_on" value="{{ old('effective_on', today()->toDateString()) }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium sm:col-span-2">{{ __('Message à la mutuelle') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="note" maxlength="1000" value="{{ old('note') }}" class="{{ $f }}"></label>
        <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Envoyer la demande') }}</button>
          <p class="mt-2 text-xs text-ink/50">{{ __('La mutuelle inscrit le salarié (s’il n’est pas encore adhérent), enregistre sa souscription puis le rattache au contrat. Ne transmettez aucune information de santé.') }}</p></div>
      </form>
    </x-tenant.panel>
  @endif

  <x-tenant.panel class="mt-6" :title="__('Demandes')" icon="history">
    @if (empty($d['requests']))
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune demande pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($d['requests'] as $r)
          <li class="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
            <div class="min-w-0"><b>{{ $r['kind_label'] }}</b> · {{ $r['person'] }}@if ($r['number']) <span class="text-xs text-ink/55">({{ __('Matricule :n', ['n' => $r['number']]) }})</span>@endif
              <span class="block text-xs text-ink/55">{{ __('Demandée le :date', ['date' => $r['created']]) }}@if ($r['by']) · {{ $r['by'] }}@endif @if ($r['effective_on']) · {{ __('à compter du :date', ['date' => $r['effective_on']]) }}@endif</span>
              @if ($r['decision_note'])<span class="block text-xs text-ink/70">{{ __('Réponse de la mutuelle :') }} {{ $r['decision_note'] }}</span>@endif</div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <span class="rounded-full px-2 py-0.5 {{ $rtones[$r['status']] ?? 'bg-mist' }}">{{ $r['status_label'] }}</span>
              @if ($canRequest && $r['status'] === 'pending')
                <form method="POST" action="{{ route('org.contracts.withdraw', [$d['mutual']['id'], $c['id'], $r['id']]) }}">@csrf<button class="text-clay hover:underline">{{ __('Retirer') }}</button></form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
</x-layouts.organization>
