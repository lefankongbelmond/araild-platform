{{-- Appel de cotisation groupé vu par l'entreprise (lot E2b, 2026-12-21) : lecture seule, aucun paiement en ligne. --}}
@php
  $c = $d['contract']; $x = $d['call']; $cur = $d['currency'];
  $fmt = fn ($v) => $cur ? $cur->format((int) $v) : number_format((int) $v, 0, ',', ' ');
  $ctones = ['issued' => 'bg-amber-50 text-amber-700', 'partial' => 'bg-brand-50 text-brand-700', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/60'];
@endphp
<x-layouts.organization title="{{ $x['reference'] }}">
  <p><a href="{{ route('org.contracts.show', [$d['mutual']['id'], $c['id']]) }}" class="text-sm text-brand-700 hover:underline">{{ __('← :ref · :name', ['ref' => $c['reference'], 'name' => $d['mutual']['name']]) }}</a></p>
  <x-tenant.hero icon="coins" kicker="{{ $x['reference'] }}" tone="teal">
    <x-slot:title>{{ __('Appel de cotisation groupé') }}</x-slot:title>
    <x-slot:subtitle>{{ $d['mutual']['name'] }} · {{ __('échéances du :a au :b', ['a' => $x['from'], 'b' => $x['to']]) }} · {{ $x['scope'] }}@if ($x['pay_by']) · {{ __('à régler avant le :date', ['date' => $x['pay_by']]) }}@endif</x-slot:subtitle>
    <x-slot:actions><span class="rounded-full px-3 py-1 text-xs {{ $ctones[$x['state']] ?? 'bg-mist' }}">{{ $x['state_label'] }}</span>
      <a href="{{ route('org.contracts.call.export', [$d['mutual']['id'], $c['id'], $x['id']]) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a></x-slot:actions>
  </x-tenant.hero>

  <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi label="{{ __('Montant appelé') }}" :value="$fmt($x['called'])" icon="coins" tone="brand"/>
    <x-tenant.kpi label="{{ __('Réglé') }}" :value="$fmt($x['paid'])" icon="check" tone="leaf"/>
    <x-tenant.kpi label="{{ __('Reste à régler') }}" :value="$fmt($x['rest'])" icon="wallet" tone="amber"/>
    <x-tenant.kpi label="{{ __('Échéances appelées') }}" :value="count($d['lines'])" icon="users" tone="violet"/>
  </div>
  @if ($x['note'])<p class="mt-4 rounded-md border border-ink/10 bg-white px-4 py-3 text-sm">{{ __('Message de la mutuelle :') }} {{ $x['note'] }}</p>@endif
  @if ($x['state'] === 'cancelled')<p class="mt-4 rounded-md border border-ink/10 bg-mist px-4 py-3 text-sm">{{ __('Appel annulé par la mutuelle :') }} {{ $x['cancel_note'] }}</p>@endif
  @if (! in_array($x['state'], ['paid', 'cancelled'], true))
    <p class="mt-4 rounded-md border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-700">{{ __('Réglez ce montant directement à la mutuelle (virement, chèque ou Mobile Money), en rappelant la référence :ref. MX-CONNECT ne reçoit aucun paiement : la mutuelle enregistre votre versement dès réception.', ['ref' => $x['reference']]) }}</p>
  @endif

  <x-tenant.panel class="mt-6" :title="__('Échéances appelées')" icon="users">
    <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
      @foreach ($d['lines'] as $l)
        <li class="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
          <div class="min-w-0"><b>{{ $l['name'] }}</b> <span class="text-xs text-ink/55">({{ __('Matricule :n', ['n' => $l['number']]) }})</span>
            <span class="block text-xs text-ink/55">{{ __('Échéance :p du :date', ['p' => $l['period'], 'date' => $l['due_date']]) }} · {{ __('employeur :a · salarié :b', ['a' => $fmt($l['employer']), 'b' => $fmt($l['worker'])]) }}</span></div>
          <div class="text-right"><span class="font-semibold">{{ $fmt($l['called']) }}</span>
            <span class="block text-xs {{ $l['paid'] >= $l['called'] ? 'text-leaf-700' : 'text-ink/55' }}">{{ __('réglé :a', ['a' => $fmt($l['paid'])]) }}</span></div>
        </li>
      @endforeach
    </ul>
  </x-tenant.panel>

  <x-tenant.panel class="mt-6" :title="__('Versements enregistrés par la mutuelle')" icon="receipt">
    @if (empty($d['payments']))
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun versement enregistré.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($d['payments'] as $p)
          <li class="py-3 text-sm"><b>{{ $fmt($p['amount']) }}</b> · {{ $p['paid_on'] }} · {{ $p['mode'] }} · {{ __('réf. :r', ['r' => $p['reference']]) }}</li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>
</x-layouts.organization>
