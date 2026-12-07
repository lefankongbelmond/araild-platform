{{-- Relevé mensuel du partenaire (lot PA4) : gagné, payé, reste à payer en fin de mois, par devise. --}}
<x-layouts.organization title="{{ __('Relevé mensuel') }}">
  <x-tenant.hero icon="receipt" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Relevé mensuel') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Commissions et bonus gagnés dans le mois (date de paiement de la facture), paiements reçus et reste à payer en fin de mois.') }}</x-slot:subtitle>
  </x-tenant.hero>
  <form method="GET" action="{{ route('org.partner.statement') }}" class="mt-6 flex flex-wrap items-end gap-2">
    <label class="block text-sm font-medium">{{ __('Mois') }}<select name="mois" class="mt-1 h-10 rounded-lg border border-ink/15 bg-white px-3 text-sm" onchange="this.form.submit()">@foreach ($months as $k => $v)<option value="{{ $k }}" @selected($st['month'] === $k)>{{ $v }}</option>@endforeach</select></label>
    <a href="{{ route('org.partner.statement.export', ['mois' => $st['month']]) }}" class="h-10 rounded-lg border border-ink/15 bg-white px-4 py-2 text-sm font-semibold text-ink/80">{{ __('Excel') }}</a>
    <a href="{{ route('org.partner.statement.export', ['mois' => $st['month'], 'format' => 'csv']) }}" class="h-10 rounded-lg border border-ink/15 bg-white px-4 py-2 text-sm font-semibold text-ink/80">{{ __('CSV') }}</a>
  </form>

  @if (empty($st['totals']))
    <x-tenant.panel class="mt-6 p-6 text-sm text-ink/70">{{ __('Rien sur ce mois.') }}</x-tenant.panel>
  @else
    <div class="mt-6 grid gap-3 sm:grid-cols-2">
      @foreach ($st['totals'] as $cid => $t)
        @php $cu = $currencies[$cid] ?? null; $f = fn ($n) => $cu ? $cu->format($n) : $n; @endphp
        <x-tenant.panel class="p-5"><h2 class="text-sm font-semibold text-ink/60">{{ $cu?->code }}</h2>
          <dl class="mt-2 grid grid-cols-3 gap-2 text-sm">
            <div><dt class="text-xs text-ink/55">{{ __('Gagné') }}</dt><dd class="font-semibold">{{ $f($t['earned']) }}</dd></div>
            <div><dt class="text-xs text-ink/55">{{ __('Payé') }}</dt><dd class="font-semibold text-leaf-700">{{ $f($t['paid']) }}</dd></div>
            <div><dt class="text-xs text-ink/55">{{ __('Reste à payer') }}</dt><dd class="font-semibold text-pine">{{ $f($t['due']) }}</dd></div>
          </dl></x-tenant.panel>
      @endforeach
    </div>
    @if ($st['earned']->isNotEmpty())
      <x-tenant.panel class="mt-6">
        <ul class="divide-y divide-ink/5">
          @foreach ($st['earned'] as $e)
            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span class="min-w-0">{{ $e->earned_on->format('d/m/Y') }} · <b>{{ $e->money($e->amount_minor) }}</b>
              <span class="block text-xs text-ink/55">{{ $e->kind === 'bonus' ? __('Bonus de campagne :name', ['name' => $e->campaign?->name]) : __('Facture :n', ['n' => $e->invoice_number]) }}</span></span>
              <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerCommission::STATUSES[$e->status] ?? $e->status) }}</span></li>
          @endforeach
        </ul>
      </x-tenant.panel>
    @endif
  @endif
</x-layouts.organization>
