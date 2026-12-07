{{-- Commissions du partenaire (lot PA3) : portefeuille par devise, détail, paiements reçus. --}}
@php $tone = ['pending' => 'bg-amber-50 text-amber-800', 'validated' => 'bg-mist text-pine', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/50', 'to_recover' => 'bg-amber-50 text-amber-800']; @endphp
<x-layouts.organization title="{{ __('Commissions') }}">
  <x-tenant.hero icon="wallet" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Commissions') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Calculées sur les factures d’abonnement payées par vos mutuelles clientes, selon votre contrat. Montants dans la devise de la facture, jamais convertis.') }}</x-slot:subtitle>
  </x-tenant.hero>

  @if (empty($wallet))
    <x-tenant.panel class="mt-6 p-6 text-sm text-ink/70">{{ __('Aucune commission pour le moment. Une commission apparaît quand une mutuelle rattachée à votre partenariat paie une facture d’abonnement.') }}</x-tenant.panel>
  @else
    <div class="mt-6 grid gap-3 sm:grid-cols-2">
      @foreach ($wallet as $cid => $w)
        @php $cu = $currencies[$cid] ?? null; $f = fn ($n) => $cu ? $cu->format($n) : $n; @endphp
        <x-tenant.panel class="p-5">
          <h2 class="text-sm font-semibold text-ink/60">{{ $cu?->code }}</h2>
          <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
            <div><dt class="text-xs text-ink/55">{{ __('À valider') }}</dt><dd class="font-semibold">{{ $f($w['pending']) }}</dd></div>
            <div><dt class="text-xs text-ink/55">{{ __('Validées, à payer') }}</dt><dd class="font-semibold text-pine">{{ $f($w['validated']) }}</dd></div>
            <div><dt class="text-xs text-ink/55">{{ __('Payées') }}</dt><dd class="font-semibold text-leaf-700">{{ $f($w['paid']) }}</dd></div>
            @if ($w['to_recover'])<div><dt class="text-xs text-ink/55">{{ __('À régulariser') }}</dt><dd class="font-semibold text-amber-800">{{ $f($w['to_recover']) }}</dd></div>@endif
          </dl>
        </x-tenant.panel>
      @endforeach
    </div>
    <x-tenant.panel class="mt-6">
      <ul class="divide-y divide-ink/5">
        @foreach ($items as $c)
          <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
            <span class="min-w-0"><b>{{ $c->money($c->amount_minor) }}</b> · {{ $c->earned_on->format('d/m/Y') }}
              <span class="block text-xs text-ink/55">@if($c->kind === 'bonus'){{ __('Bonus de campagne :name', ['name' => $c->campaign?->name]) }}@else{{ __('Facture :n de :base au taux de :rate %', ['n' => $c->invoice_number, 'base' => $c->money($c->base_minor), 'rate' => rtrim(rtrim(number_format($c->rate_bp / 100, 2, ',', ''), '0'), ',')]) }}@endif @if($c->cancel_reason) · {{ $c->cancel_reason }}@endif</span></span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tone[$c->status] ?? '' }}">{{ __(\App\Models\Partner\PartnerCommission::STATUSES[$c->status] ?? $c->status) }}</span>
          </li>
        @endforeach
      </ul>
      @if ($items->hasPages())<div class="border-t border-ink/5 px-6 py-3">{{ $items->links() }}</div>@endif
    </x-tenant.panel>
  @endif

  @if ($payments->isNotEmpty())
    <x-tenant.panel class="mt-6">
      <h2 class="px-6 pt-6 pb-4 text-lg font-bold text-[#0B1F3A]">{{ __('Paiements reçus') }}</h2>
      <ul class="divide-y divide-ink/5 border-t border-ink/5">
        @foreach ($payments as $p)
          <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm"><span>{{ $p->paid_on->format('d/m/Y') }} · <b>{{ $p->currency?->format($p->amount_minor) }}</b></span>
            <span class="text-xs text-ink/55">{{ __(\App\Models\Partner\PartnerCommissionPayment::METHODS[$p->method] ?? $p->method) }} · {{ $p->reference }}</span></li>
        @endforeach
      </ul>
    </x-tenant.panel>
  @endif
</x-layouts.organization>
