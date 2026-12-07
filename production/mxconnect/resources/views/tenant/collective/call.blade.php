{{-- Appel de cotisation groupé : lignes, versements de l'employeur, annulation (lot E2b, 2026-12-21). --}}
<x-layouts.tenant :title="$call->reference">
  @php
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $c = $call->contract;
    $ct = ['issued' => 'bg-amber-50 text-amber-700', 'partial' => 'bg-brand-50 text-brand-700', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/60'];
    $events = ['issued' => __('Émission'), 'payment' => __('Versement enregistré'), 'cancelled' => __('Annulation')];
  @endphp
  <p><a href="{{ route('collective.show', $c->id) }}" class="text-sm text-brand-700 hover:underline">{{ __('← :ref · :name', ['ref' => $c->reference, 'name' => $c->employer_name]) }}</a></p>
  <x-tenant.hero icon="coins" :kicker="$call->reference" tone="brand">
    <x-slot:title>{{ __('Appel de cotisation groupé') }}</x-slot:title>
    <x-slot:subtitle>{{ $c->employer_name }} · {{ __('échéances du :a au :b', ['a' => $call->period_from->format('d/m/Y'), 'b' => $call->period_to->format('d/m/Y')]) }} · {{ $call->scopeLabel() }}@if ($call->pay_by) · {{ __('à régler avant le :date', ['date' => $call->pay_by->format('d/m/Y')]) }}@endif</x-slot:subtitle>
    <x-slot:actions><span class="rounded-full px-3 py-1 text-xs {{ $ct[$st['state']] ?? 'bg-mist' }}">{{ \App\Models\Tenant\CollectiveCall::statusLabel($st['state']) }}</span>
      <a href="{{ route('collective.calls.export', $call->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a></x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi label="{{ __('Montant appelé') }}" :value="$cur->format($st['called'])" icon="coins" tone="brand"/>
    <x-tenant.kpi label="{{ __('Réglé') }}" :value="$cur->format($st['paid'])" icon="check" tone="leaf"/>
    <x-tenant.kpi label="{{ __('Reste à régler') }}" :value="$cur->format($st['rest'])" icon="wallet" tone="amber"/>
    <x-tenant.kpi label="{{ __('Échéances appelées') }}" :value="$st['lines']->count()" icon="users" tone="violet"/>
  </div>
  @if ($call->note)<p class="mt-4 rounded-md border border-ink/10 bg-white px-4 py-3 text-sm">{{ __('Message à l’employeur :') }} {{ $call->note }}</p>@endif
  @if ($call->status === 'cancelled')<p class="mt-4 rounded-md border border-ink/10 bg-mist px-4 py-3 text-sm">{{ __('Appel annulé :') }} {{ $call->cancel_note }}</p>@endif

  <x-tenant.panel class="mt-6" :title="__('Échéances appelées')" icon="users">
    <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
      @foreach ($st['lines'] as $l)
        @php $mem = $l->worker?->member; @endphp
        <li class="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
          <div class="min-w-0"><b>{{ trim(($mem?->last_name ?? '') . ' ' . ($mem?->first_name ?? '')) }}</b>
            <span class="text-xs text-ink/55">({{ __('Matricule :n', ['n' => $l->employee_number]) }}@if ($mem) · <a href="{{ route('contributions.member', $mem->id) }}" class="text-brand-700 hover:underline">{{ $mem->member_code }}</a>@endif)</span>
            <span class="block text-xs text-ink/55">{{ __('Échéance :p du :date', ['p' => $l->period, 'date' => $l->due_date->format('d/m/Y')]) }} · {{ __('employeur :a · salarié :b', ['a' => $cur->format($l->employer_minor), 'b' => $cur->format($l->worker_minor)]) }}</span></div>
          <div class="text-right"><span class="font-semibold">{{ $cur->format($l->called_minor) }}</span>
            <span class="block text-xs {{ $l->paid_minor >= $l->called_minor ? 'text-leaf-700' : 'text-ink/55' }}">{{ __('réglé :a', ['a' => $cur->format($l->paid_minor)]) }}</span></div>
        </li>
      @endforeach
    </ul>
  </x-tenant.panel>

  <x-tenant.panel class="mt-6" :title="__('Versements de l’employeur')" icon="receipt">
    @if ($call->payments->isEmpty())
      <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucun versement enregistré.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($call->payments->sortByDesc('id') as $p)
          <li class="py-3 text-sm"><b>{{ $cur->format($p->amount_minor) }}</b> · {{ $p->paid_on->format('d/m/Y') }} · {{ $p->modeLabel() }} · {{ __('réf. :r', ['r' => $p->reference]) }}
            <span class="block text-xs text-ink/55">{{ __('Encaissements :list', ['list' => implode(', ', (array) $p->collection_refs)]) }}</span></li>
        @endforeach
      </ul>
    @endif
    @if ($canPay && $call->status === 'issued' && $st['rest'] > 0)
      <form method="POST" action="{{ route('collective.calls.pay', $call->id) }}" class="grid gap-3 border-t border-ink/5 px-5 py-4 sm:grid-cols-2 sm:px-6">@csrf
        <p class="text-sm font-semibold sm:col-span-2">{{ __('Enregistrer un versement reçu') }}</p>
        <label class="block text-sm font-medium">{{ __('Montant (:c)', ['c' => $cur->code]) }}<input name="amount" required inputmode="decimal" value="{{ old('amount', number_format($st['rest'] / (10 ** $cur->minor_unit), $cur->minor_unit, '.', '')) }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Date de réception') }}<input type="date" name="paid_on" required max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Mode') }}<select name="mode" class="{{ $f }}">@foreach (\App\Models\Tenant\CollectiveCallPayment::MODES as $k => $v)<option value="{{ $k }}" @selected(old('mode', 'bank') === $k)>{{ __($v) }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Référence du versement') }}<input name="reference" required maxlength="40" value="{{ old('reference') }}" placeholder="{{ __('n° de virement, de chèque…') }}" class="{{ $f }}"></label>
        <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Enregistrer le versement') }}</button></div>
        <p class="text-xs text-ink/50 sm:col-span-2">{{ __('Enregistrez seulement un argent déjà reçu par la mutuelle. Le versement est réparti sur les échéances, la plus ancienne d’abord : un encaissement (reçu et mouvement de trésorerie) par salarié et par échéance. Un encaissement erroné s’annule depuis le relevé de cotisations de l’adhérent (contrôle « 4 yeux »).') }}</p>
      </form>
    @endif
  </x-tenant.panel>

  @if ($canCancel && $call->status === 'issued' && $st['paid'] === 0)
    <x-tenant.panel class="mt-6" :title="__('Annuler l’appel')" icon="alert">
      <form method="POST" action="{{ route('collective.calls.cancel', $call->id) }}" class="flex flex-wrap items-end gap-2 px-5 pb-4 sm:px-6">@csrf
        <label class="min-w-0 flex-1 text-sm">{{ __('Motif de l’annulation') }}<input name="note" required minlength="5" maxlength="500" class="{{ $f }}"></label>
        <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Annuler l’appel') }}</button>
      </form>
    </x-tenant.panel>
  @endif

  @if ($call->history)
    <x-tenant.panel class="mt-6" :title="__('Historique')" icon="history">
      <ul class="space-y-1 px-5 pb-4 text-xs text-ink/70 sm:px-6">
        @foreach (array_reverse($call->history) as $h)
          <li>{{ \Illuminate\Support\Carbon::parse($h['at'])->format('d/m/Y H:i') }} · {{ $events[$h['event']] ?? $h['event'] }}@if (! empty($h['by'])) · {{ $h['by'] }}@endif @if (! empty($h['note'])) · {{ $h['note'] }}@endif</li>
        @endforeach
      </ul>
    </x-tenant.panel>
  @endif
</x-layouts.tenant>
