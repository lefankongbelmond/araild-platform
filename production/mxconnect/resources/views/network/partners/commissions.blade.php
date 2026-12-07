{{-- Commissions des partenaires (lot PA3) : grille, calcul, validation, paiement enregistré. --}}
@php
  $field = 'mt-1 h-9 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm';
  $tone = ['pending' => 'bg-amber-50 text-amber-800', 'validated' => 'bg-mist text-pine', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/50', 'to_recover' => 'bg-clay/5 text-clay'];
  $canValidate = $can('network.partners.commissions.validate');
@endphp
<x-layouts.network title="{{ __('Commissions partenaires') }}">
  <h1 class="text-2xl font-semibold tracking-tight">{{ __('Commissions partenaires') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Calculées sur les factures d’abonnement PAYÉES des mutuelles rattachées à un partenaire, selon la grille ci-dessous. Sans grille, aucune commission. Montants dans la devise de la facture, jamais convertis. Le paiement est enregistré par une autre personne que celle qui a validé.') }}</p>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Grille') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Une ligne n’est jamais modifiée : terminez-la et créez-en une nouvelle. La ligne d’une offre l’emporte sur la ligne « toutes les offres » ; la ligne retenue est celle en vigueur à la date de paiement de la facture. Durée : seules les factures dont la période commence dans ce nombre de mois après le rattachement de la mutuelle donnent lieu à commission.') }}</p>
    </div>
    @forelse ($rules as $r)
      <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6 {{ $r->valid_to && $r->valid_to->isPast() ? 'text-ink/50' : '' }}">
        <div class="min-w-0"><b>{{ $r->ratePercent() }}</b> · {{ $r->plan?->name ?? __('Toutes les offres') }} · {{ __(':n mois', ['n' => $r->recurrence_months]) }}
          <div class="text-xs text-ink/55">{{ __('du :date', ['date' => $r->valid_from->format('d/m/Y')]) }}@if($r->valid_to) {{ __('au :date', ['date' => $r->valid_to->format('d/m/Y')]) }}@endif @if($r->note) · {{ $r->note }}@endif @if($r->created_by_name) · {{ $r->created_by_name }}@endif</div></div>
        @if (! $r->valid_to && $can('network.partners.commissions.rules.end'))
          <form method="POST" action="{{ route('network.partners.commissions.rules.end', $r->id) }}" class="flex items-end gap-2">@csrf
            <input type="date" name="valid_to" required value="{{ now()->toDateString() }}" class="h-9 rounded-xl border border-ink/10 bg-white px-2 text-sm" aria-label="{{ __('Date de fin') }}">
            <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm text-clay">{{ __('Terminer') }}</button></form>
        @endif
      </div>
    @empty
      <p class="border-t border-ink/5 px-5 py-6 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune ligne : aucune commission n’est calculée.') }}</p>
    @endforelse
    @if ($can('network.partners.commissions.rules.store'))
      <form method="POST" action="{{ route('network.partners.commissions.rules.store') }}" class="grid gap-3 border-t border-ink/5 bg-mist/40 px-5 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">@csrf
        <label class="block text-xs font-medium text-ink/70">{{ __('Offre') }}<select name="billing_plan_id" class="{{ $field }}"><option value="">{{ __('Toutes les offres') }}</option>@foreach ($plans as $pl)<option value="{{ $pl->id }}">{{ $pl->name }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Taux (%)') }}<input name="rate" required inputmode="decimal" placeholder="10" class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Durée (mois)') }}<input type="number" name="recurrence_months" required min="1" max="120" value="12" class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('À partir du') }}<input type="date" name="valid_from" required value="{{ now()->toDateString() }}" class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70 sm:col-span-2">{{ __('Note (contrat, décision)') }}<input name="note" maxlength="255" class="{{ $field }}"></label>
        <div class="flex items-end"><button class="h-9 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Ajouter à la grille') }}</button></div>
      </form>
    @endif
  </section>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Commissions et bonus') }}</h2>
      <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('network.partners.commissions') }}" class="flex flex-wrap items-center gap-2"><input type="hidden" name="statut" value="{{ $status }}">
          <select name="partenaire" class="h-9 rounded-xl border border-ink/10 bg-white px-3 text-sm" aria-label="{{ __('Partenaire') }}" onchange="this.form.submit()"><option value="">{{ __('Tous les partenaires') }}</option>@foreach ($partners as $pt)<option value="{{ $pt->id }}" @selected($orgId === $pt->id)>{{ $pt->name }}</option>@endforeach</select></form>
        @if ($can('network.partners.commissions.compute'))
          <form method="POST" action="{{ route('network.partners.commissions.compute') }}">@csrf<button class="h-9 rounded-xl border border-ink/15 px-3 text-sm text-navy">{{ __('Calculer maintenant') }}</button></form>
        @endif
      </div>
    </div>
    <nav class="mb-2 flex flex-wrap gap-2 px-5 text-sm sm:px-6" aria-label="{{ __('Filtrer par état') }}">
      @foreach (\App\Models\Partner\PartnerCommission::STATUSES as $k => $v)
        @php $sum = $totals->where('status', $k); @endphp
        <a href="{{ route('network.partners.commissions', ['statut' => $k, 'partenaire' => $orgId]) }}" class="rounded-full px-3 py-1 {{ $status === $k ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}">{{ __($v) }} ({{ (int) $sum->sum('n') }})</a>
      @endforeach
    </nav>
    @php $sum = $totals->where('status', $status); @endphp
    @if ($sum->isNotEmpty())<p class="mb-2 px-5 text-sm text-ink/70 sm:px-6">{{ __('Total :') }} @foreach ($sum as $t)<b dir="ltr">{{ $t->currency?->format((int) $t->total) }}</b>@if(! $loop->last) · @endif @endforeach</p>@endif

    @if ($items->isEmpty())
      <p class="border-t border-ink/5 px-5 py-8 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune commission dans cet état.') }}</p>
    @else
      <form method="POST" id="cm-form" action="{{ $payable ? route('network.partners.commissions.pay', $orgId) : route('network.partners.commissions.validate') }}">@csrf
        @foreach ($items as $c)
          <div class="flex flex-wrap items-start justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6">
            <label class="flex min-w-0 items-start gap-2">
              @if (($status === 'pending' && $canValidate) || $payable)<input type="checkbox" name="ids[]" value="{{ $c->id }}" class="mt-1" @disabled($payable && (int) $c->validated_by_id === $me)>@endif
              <span class="min-w-0"><b>{{ $c->money($c->amount_minor) }}</b> · {{ $c->organization?->name }}
                <span class="ml-2 rounded-full px-2 py-0.5 text-xs {{ $tone[$c->status] ?? '' }}">{{ __(\App\Models\Partner\PartnerCommission::STATUSES[$c->status] ?? $c->status) }}</span>
                <span class="block text-xs text-ink/55">@if($c->kind === 'bonus'){{ __('Bonus de campagne :name', ['name' => $c->campaign?->name]) }}@else{{ __('Facture :n de :base au taux de :rate %', ['n' => $c->invoice_number, 'base' => $c->money($c->base_minor), 'rate' => rtrim(rtrim(number_format($c->rate_bp / 100, 2, ',', ''), '0'), ',')]) }}@endif · {{ __('le :date', ['date' => $c->earned_on->format('d/m/Y')]) }}@if($c->validated_by_name) · {{ __('validée par :name', ['name' => $c->validated_by_name]) }}@endif</span>
                @if ($c->cancel_reason)<span class="block text-xs text-clay">{{ $c->cancel_reason }}</span>@endif</span>
            </label>
            @if (in_array($c->status, ['pending', 'validated'], true) && $can('network.partners.commissions.cancel'))
              <details class="text-xs"><summary class="cursor-pointer text-clay">{{ __('Annuler') }}</summary>
                <div class="mt-2 flex flex-wrap items-end gap-2"><input form="cancel-{{ $c->id }}" name="reason" required minlength="5" maxlength="255" placeholder="{{ __('Motif') }}" class="h-9 min-w-0 rounded-xl border border-ink/10 bg-white px-3 text-sm">
                  <button form="cancel-{{ $c->id }}" class="h-9 rounded-xl border border-clay/40 px-3 text-sm text-clay">{{ __('Confirmer') }}</button></div></details>
            @endif
          </div>
        @endforeach
        @if ($status === 'pending' && $canValidate)
          <div class="border-t border-ink/5 px-5 py-3 sm:px-6"><button class="h-9 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Valider la sélection') }}</button></div>
        @elseif ($payable && $can('network.partners.commissions.pay'))
          <div class="grid gap-3 border-t border-ink/5 bg-mist/40 px-5 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            <p class="text-xs text-ink/60 sm:col-span-2">{{ __('Enregistrez un paiement déjà effectué : cochez les commissions réglées (même devise). Les commissions que vous avez validées vous-même ne peuvent pas être cochées.') }}</p>
            <label class="block text-xs font-medium text-ink/70">{{ __('Moyen') }}<select name="method" class="{{ $field }}">@foreach (\App\Models\Partner\PartnerCommissionPayment::METHODS as $k => $v)<option value="{{ $k }}">{{ __($v) }}</option>@endforeach</select></label>
            <label class="block text-xs font-medium text-ink/70">{{ __('Référence') }}<input name="reference" required minlength="3" maxlength="120" class="{{ $field }}"></label>
            <label class="block text-xs font-medium text-ink/70">{{ __('Date du paiement') }}<input type="date" name="paid_on" required value="{{ now()->toDateString() }}" class="{{ $field }}"></label>
            <label class="block text-xs font-medium text-ink/70">{{ __('Versement CamPay (si moyen CamPay)') }}<select name="partner_payout_id" class="{{ $field }}"><option value="">—</option>@foreach ($payouts as $po)<option value="{{ $po->id }}">{{ $po->created_at->format('d/m/Y') }} · {{ \App\Support\Locales::number($po->amount_minor) }} XAF</option>@endforeach</select></label>
            <div class="sm:col-span-2"><button class="h-9 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Enregistrer le paiement') }}</button></div>
          </div>
        @elseif ($status === 'validated' && ! $orgId)
          <p class="border-t border-ink/5 px-5 py-3 text-xs text-ink/55 sm:px-6">{{ __('Choisissez un partenaire pour enregistrer un paiement.') }}</p>
        @endif
      </form>
      @foreach ($items as $c)<form method="POST" id="cancel-{{ $c->id }}" action="{{ route('network.partners.commissions.cancel', $c->id) }}">@csrf</form>@endforeach
      @if ($items->hasPages())<div class="border-t border-ink/5 px-5 py-3 sm:px-6">{{ $items->links() }}</div>@endif
    @endif
  </section>

  @if ($payments->isNotEmpty())
    <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
      <h2 class="px-5 py-4 text-lg font-bold text-navy sm:px-6">{{ __('Paiements enregistrés') }}</h2>
      @foreach ($payments as $p)
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ink/5 px-5 py-2.5 text-sm sm:px-6">
          <span class="min-w-0">{{ $p->paid_on->format('d/m/Y') }} · <b>{{ $p->currency?->format($p->amount_minor) }}</b> · {{ __(\App\Models\Partner\PartnerCommissionPayment::METHODS[$p->method] ?? $p->method) }} · {{ $p->reference }}</span>
          <span class="text-xs text-ink/55">{{ $p->recorded_by_name }}</span>
        </div>
      @endforeach
    </section>
  @endif
</x-layouts.network>
