{{--
  Abonnement MX-CONNECT de la mutuelle (phase 2, lot S3 — 2026-12-08) : consultation seule.
  Offre, modules inclus, plafond d'adhérents, factures de la plateforme.
--}}
<x-layouts.tenant :title="__('Abonnement MX-CONNECT')">
  @php
    $statusLabels = array_map('__', \App\Models\Central\BillingSubscription::STATUSES);
    $tone = ['active' => 'bg-leaf-50 text-leaf-700', 'trialing' => 'bg-leaf-50 text-leaf-700', 'past_due' => 'bg-amber-50 text-amber-700', 'suspended' => 'bg-clay/10 text-clay', 'cancelled' => 'bg-mist text-ink/60'];
    $invStatus = ['issued' => __('Émise'), 'paid' => __('Payée'), 'overdue' => __('En retard'), 'void' => __('Annulée')];
  @endphp
  <x-tenant.hero icon="receipt" :kicker="__('Paramètres')" tone="brand">
    <x-slot:title>{{ __('Abonnement MX-CONNECT') }}</x-slot:title>
    <x-slot:subtitle>{{ __('L’offre de la mutuelle sur la plateforme, les modules inclus et les factures de la plateforme.') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('settings.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Tous les paramètres') }}</a></x-slot:actions>
  </x-tenant.hero>

  @if (! $sub)
    <div class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm text-ink/70">
      {{ __('Aucun abonnement n’est enregistré pour la mutuelle : tous les modules restent ouverts, sans plafond d’adhérents.') }}
    </div>
  @else
    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
      <section class="rounded-lg border border-ink/10 bg-white p-5">
        <h2 class="font-semibold text-navy">{{ __('Offre') }}</h2>
        <dl class="mt-3 space-y-2 text-sm">
          <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Offre') }}</dt><dd class="font-medium">{{ $sub->plan?->name ?? '—' }}@if ($sub->plan?->tier) <span class="text-ink/50">({{ \App\Support\ProductCatalog::TIERS[$sub->plan->tier] ?? $sub->plan->tier }})</span>@endif</dd></div>
          <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Statut') }}</dt><dd><span class="rounded-full px-2 py-0.5 text-xs {{ $tone[$sub->status] ?? 'bg-mist text-ink/60' }}">{{ $statusLabels[$sub->status] ?? $sub->status }}</span></dd></div>
          @if ($sub->status_reason && in_array($sub->status, ['suspended', 'cancelled'], true))
            <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Motif') }}</dt><dd>{{ $sub->status_reason }}</dd></div>
          @endif
          <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Période en cours') }}</dt><dd>{{ $sub->current_period_start?->format('d/m/Y') }} → {{ $sub->current_period_end?->format('d/m/Y') }}</dd></div>
          @if ($sub->plan?->currency)
            <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Prix') }}</dt><dd>{{ $sub->plan->currency->format($sub->plan->price_minor) }} / {{ $sub->plan->interval === 'annual' ? __('an') : __('mois') }}</dd></div>
          @endif
          <div class="flex flex-wrap justify-between gap-2"><dt class="text-ink/55">{{ __('Adhérents') }}</dt>
            <dd>@if ($ceiling !== null){{ __(':count sur :max (actifs et suspendus)', ['count' => $counted, 'max' => $ceiling]) }}@else{{ __(':count (sans plafond)', ['count' => $counted]) }}@endif</dd></div>
        </dl>
        @if ($ceiling !== null && $counted >= $ceiling)
          <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('Le plafond est atteint : aucun nouvel adhérent ne peut être enregistré tant que l’offre n’est pas changée.') }}</p>
        @endif
        @if (in_array($sub->status, ['suspended', 'cancelled'], true))
          <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('Consultation seule : vos données restent consultables et exportables. Le portail prestataire reste ouvert pour ne pas interrompre les soins.') }}</p>
        @endif
      </section>

      <section class="rounded-lg border border-ink/10 bg-white p-5">
        <h2 class="font-semibold text-navy">{{ __('Modules') }}</h2>
        <ul class="mt-3 space-y-3 text-sm">
          @foreach ($catalog as $code => [$label, $desc])
            @php $in = $modules === null || in_array($code, $modules, true); @endphp
            <li class="flex items-start gap-3">
              <span class="mt-0.5 rounded-full px-2 py-0.5 text-xs {{ $in ? 'bg-leaf-50 text-leaf-700' : 'bg-mist text-ink/60' }}">{{ $in ? __('Inclus') : __('Consultation seule') }}</span>
              <span class="min-w-0"><b class="text-navy">{{ __($label) }}</b><span class="block text-xs text-ink/55">{{ __($desc) }}</span></span>
            </li>
          @endforeach
        </ul>
      </section>
    </div>

    @if ($pendingTx)
      @include('payments._campay-wait', ['tx' => $pendingTx, 'statusUrl' => route('settings.subscription.payment', $pendingTx->id), 'doneUrl' => route('settings.subscription')])
    @endif
    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Factures de la plateforme') }}</h2>
      @if ($invoices->isEmpty())
        <p class="mt-3 text-sm text-ink/55">{{ __('Aucune facture pour le moment.') }}</p>
      @else
        <ul class="mt-3 divide-y divide-ink/5 text-sm">
          @foreach ($invoices as $inv)
            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
              <span class="min-w-0"><span class="font-mono text-xs">{{ $inv->number }}</span> · {{ $inv->period_start?->format('d/m/Y') }} → {{ $inv->period_end?->format('d/m/Y') }}</span>
              <span class="flex flex-wrap items-center gap-2">
                <b>{{ $inv->currency ? $inv->currency->format($inv->amount_minor) : $inv->amount_minor }}</b>
                <span class="text-xs text-ink/55">{{ __('échéance :date', ['date' => $inv->due_on?->format('d/m/Y')]) }}</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $inv->status === 'paid' ? 'bg-leaf-50 text-leaf-700' : ($inv->status === 'overdue' ? 'bg-amber-50 text-amber-700' : 'bg-mist text-ink/60') }}">{{ $invStatus[$inv->status] ?? $inv->status }}</span>
              </span>
              @if ($campay && in_array($inv->status, ['issued', 'overdue'], true) && \App\Payments\CamPay\CamPayService::isXaf($inv->currency)
                   && ! ($pendingTx && $pendingTx->status === 'pending' && (int) $pendingTx->subject_id === (int) $inv->id))
                <form method="POST" action="{{ route('settings.subscription.pay', $inv->id) }}" class="flex w-full flex-wrap items-end gap-2 rounded-lg bg-mist/60 p-3">@csrf
                  <label class="block min-w-0 flex-1 text-xs font-medium text-ink/70">{{ __('Numéro MTN ou Orange Money qui paie') }}
                    <input name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" placeholder="6 70 00 00 00" class="mt-1 h-10 w-full rounded-lg border border-ink/15 bg-white px-3 text-sm"></label>
                  <button class="h-10 rounded-lg bg-pine px-4 text-sm font-semibold text-white">{{ __('Payer par Mobile Money') }}</button>
                  @if ($campayDemo)<span class="w-full text-xs text-amber-700">{{ __('Mode démo CamPay : environnement de test.') }}</span>@endif
                </form>
              @endif
            </li>
          @endforeach
        </ul>
        <p class="mt-3 text-xs text-ink/50">{{ $campay ? __('Réglez par Mobile Money (CamPay) : la facture passe « payée » dès que CamPay confirme le paiement. Vous pouvez aussi régler hors de la plateforme ; l’équipe MX-CONNECT enregistre alors le paiement à réception.') : __('Les factures sont réglées hors de la plateforme ; l’équipe MX-CONNECT enregistre le paiement à réception.') }}</p>
      @endif
    </section>
  @endif
</x-layouts.tenant>
