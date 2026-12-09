@php $health = \App\Support\TenantAccess::can('capacite.donnees-sante'); @endphp
<x-layouts.tenant :title="__('mxconnect.claim.title')">
  <a href="{{ route('claims.index') }}" class="text-sm text-ink/50 hover:underline">&larr; {{ __('mxconnect.back') }}</a>

  <div class="mt-2 flex items-start justify-between">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">{{ $claim->member->last_name }} {{ $claim->member->first_name }}</h1>
      <p class="mt-1 text-sm text-ink/50">{{ __('mxconnect.claim.opened_on') }} {{ $claim->opened_on?->format('d/m/Y') }}@if ($health && $claim->reason) · {{ $claim->reason }}@endif</p>
      @unless ($health)<p class="mt-1 text-xs text-ink/45">{{ __('Vue « montants » : le détail médical (motif, actes) est réservé aux gestionnaires des prestations, au contrôleur et à l’administrateur.') }}</p>@endunless
    </div>
    <span class="rounded-full border px-3 py-1 text-sm {{ $claim->status === 'open' ? 'border-pine/30 text-pine' : 'border-ink/20 text-ink/50' }}">{{ __('mxconnect.claim.status_'.$claim->status) }}</span>
  </div>

  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/40 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  {{-- Rights block feedback (prestation capture refused) --}}
  @if (session('rights_block'))
    <div class="mt-4 rounded-md border border-clay/40 bg-clay/5 px-4 py-3 text-sm text-clay">
      <b>{{ __('mxconnect.prestation.rights_blocked') }}</b>
      <ul class="mt-1 list-disc pl-5">
        @foreach (session('rights_block') as $r)<li>{{ __('mxconnect.rights.'.$r) }}</li>@endforeach
      </ul>
    </div>
  @endif

  <div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- Prestations --}}
    <div class="min-w-0 lg:col-span-2 space-y-6">
      <div class="rounded-lg border border-ink/10 bg-white p-4">
        <h2 class="font-medium">{{ __('mxconnect.claim.prestations') }}</h2>
        <div class="mt-3 overflow-x-auto"><table class="w-full text-sm">
          <thead class="text-left text-ink/50"><tr>
            <th class="py-1">{{ __('mxconnect.prestation.act') }}</th>
            <th class="py-1">{{ __('mxconnect.prestation.provider') }}</th>
            <th class="py-1">{{ __('mxconnect.prestation.date') }}</th>
            <th class="py-1">{{ __('mxconnect.prestation.total') }}</th>
            <th class="py-1">{{ __('mxconnect.prestation.mutual_part') }}</th>
            <th class="py-1">{{ __('mxconnect.status') }}</th>
            <th class="py-1"></th>
          </tr></thead>
          <tbody class="divide-y divide-ink/5">
            @forelse ($claim->prestations as $p)
              @php $pb = ['captured'=>'clay','validated'=>'pine','rejected'=>'ink/40','controlled'=>'sage'][$p->status] ?? 'ink/50'; @endphp
              <tr>
                <td class="py-2">{{ $health ? $p->actType?->label : 'Prestation n° ' . $p->id }}
                  @if ($p->source === 'provider')<span class="ml-1 rounded bg-mist px-1 text-[10px] text-ink/60">{{ __('portail') }}</span>@endif
                  @if (($alerts[$p->id] ?? collect())->isNotEmpty())
                    <span class="ml-1 rounded bg-clay/10 px-1 text-[10px] text-clay">⚠ {{ $alerts[$p->id]->count() }}</span>
                  @endif
                </td>
                <td class="py-2 text-ink/60">{{ $providers[$p->provider_id] ?? '#'.$p->provider_id }}</td>
                <td class="py-2">{{ $p->care_date?->format('d/m/Y') }}</td>
                <td class="py-2">{{ $currency->format($p->total_minor) }}</td>
                <td class="py-2 font-medium">{{ $currency->format($p->mutual_part_minor) }}</td>
                <td class="py-2 text-{{ $pb }}">{{ __('mxconnect.prestation.status_'.$p->status) }}</td>
                <td class="py-2 text-right">
                  @if ($p->status === 'captured' && $p->isCapturedBy(auth()->user()))
                    <span class="text-xs text-ink/45" title="{{ __('Contrôle « 4 yeux »') }}">{{ __('Votre saisie : à valider par une autre personne') }}</span>
                  @elseif ($p->status === 'captured' && \App\Support\TenantAccess::can('claims.prestations.validate'))
                    <form method="POST" action="{{ route('claims.prestations.validate', [$claim, $p]) }}" class="inline">@csrf<button class="text-xs text-pine hover:underline">{{ __('mxconnect.prestation.validate') }}</button></form>
                    {{-- Rejet motivé (2026-11-15) : le motif est montré au prestataire, jamais de diagnostic. --}}
                    <details class="ml-2 inline-block text-left align-top">
                      <summary class="cursor-pointer text-xs text-clay hover:underline">{{ __('mxconnect.prestation.reject') }}</summary>
                      <form method="POST" action="{{ route('claims.prestations.reject', [$claim, $p]) }}" class="mt-2 grid gap-2" style="min-width:14rem">@csrf
                        <label class="text-xs text-ink/60" for="rej-{{ $p->id }}">{{ __('Motif du rejet (visible par le prestataire, sans diagnostic)') }}</label>
                        <textarea id="rej-{{ $p->id }}" name="note" required minlength="5" maxlength="500" rows="2" class="w-full rounded-md border border-ink/15 px-2 py-1 text-xs"></textarea>
                        <button class="rounded-md bg-clay px-3 py-1 text-xs font-semibold text-white">{{ __('Confirmer le rejet') }}</button>
                      </form>
                    </details>
                  @endif
                  @if ($p->status === 'rejected' && $p->decision_note)<div class="mt-1 text-left text-xs text-ink/55" style="max-width:20rem">{{ __('Motif : :decision_note', ['decision_note' => $p->decision_note]) }}</div>@endif
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="py-6 text-center text-ink/40">{{ __('mxconnect.prestation.empty') }}</td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div>

      {{-- Add prestation --}}
      @if ($claim->status === 'open' && \App\Support\TenantAccess::can('claims.prestations.store'))
      <form method="POST" action="{{ route('claims.prestations.store', $claim) }}" class="rounded-lg border border-ink/10 bg-white p-4">
        @csrf
        <h2 class="font-medium">{{ __('mxconnect.prestation.add') }}</h2>
        <div class="mt-3 grid grid-cols-2 gap-3">
          <select name="act_type_id" required class="rounded-md border-ink/20 px-3 py-2 text-sm">
            <option value="">{{ __('mxconnect.prestation.act') }}…</option>
            @foreach ($actTypes as $a)<option value="{{ $a->id }}">{{ $a->label }}</option>@endforeach
          </select>
          <select name="provider_id" required class="rounded-md border-ink/20 px-3 py-2 text-sm">
            <option value="">{{ __('mxconnect.prestation.provider') }}…</option>
            @foreach ($careProviders as $cp)<option value="{{ $cp->id }}">{{ $cp->name }}</option>@endforeach
          </select>
          <input name="care_date" type="date" required class="rounded-md border-ink/20 px-3 py-2 text-sm">
          <input name="total" type="number" step="any" min="0" placeholder="{{ __('mxconnect.prestation.total') }} ({{ $currency->symbol }})" required class="rounded-md border-ink/20 px-3 py-2 text-sm">
          <label class="col-span-2 flex items-start gap-2 text-sm"><input type="checkbox" name="emergency" value="1" class="mt-1"> {{ __('Urgence (stabilisation du patient) : la carence ne s’applique pas aux garanties qui l’exemptent') }}</label>
          <label class="col-span-2 flex items-start gap-2 text-sm"><input type="checkbox" name="accident" value="1" class="mt-1"> {{ __('Accident : délai de carence « accident » de la garantie, s’il est défini') }}</label>
        </div>
        <button class="mt-3 rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-ink transition">{{ __('mxconnect.prestation.add') }}</button>
      </form>
      @endif
    </div>

    {{-- Settlement panel --}}
    <div class="space-y-4 self-start">
      <div class="rounded-lg border border-ink/10 bg-white p-4">
        <h2 class="font-medium">{{ __('mxconnect.settlement.title') }}</h2>
        <p class="mt-2 text-sm text-ink/60">{{ __('mxconnect.settlement.mutual_liability') }}</p>
        <p class="text-2xl font-semibold text-pine">{{ $currency->format($claim->mutualTotalMinor()) }}</p>

        @if ($claim->mutualTotalMinor() > 0)
          {{-- Reimbursement path --}}
          @if (! $claim->reimbursement)
            @if (\App\Support\TenantAccess::can('claims.reimbursement.request'))
            <form method="POST" action="{{ route('claims.reimbursement.request', $claim) }}" class="mt-3">@csrf
              <button class="w-full rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-ink transition">{{ __('mxconnect.settlement.request_reimbursement') }}</button>
            </form>
            @endif
          @else
            <div class="mt-3 rounded-md bg-mist px-3 py-2 text-sm">
              {{ __('mxconnect.settlement.reimbursement') }}: <b>{{ __('mxconnect.settlement.status_'.$claim->reimbursement->status) }}</b>
              @php $rb = $claim->reimbursement; $rbAttrs = $rb->getAttributes(); @endphp
              @if ($rb->status === 'paid' && ! empty($rbAttrs['payment_reference']))
                <div class="mt-1 text-xs text-ink/60">{{ __(':mode · réf. :reference · le :date', ['mode' => __(\App\Services\Tenant\ProviderBillingService::MODES[$rbAttrs['payment_mode']] ?? (string) $rbAttrs['payment_mode']), 'reference' => $rbAttrs['payment_reference'], 'date' => \Illuminate\Support\Carbon::parse($rbAttrs['paid_on'])->format('d/m/Y')]) }}</div>
              @endif
              @if ($rb->status !== 'paid' && \App\Support\TenantAccess::can('claims.reimbursement.pay'))
                <form method="POST" action="{{ route('claims.reimbursement.pay', [$claim, $rb]) }}" class="mt-2 grid gap-2"
                      onsubmit="return window.confirm({{ Js::from(__('Enregistrer le paiement de :amount ? Seulement si le paiement a été effectué.', ['amount' => $currency->format((int) ($rb->granted_minor ?? $rb->requested_minor))])) }})">@csrf
                  <p class="text-xs text-ink/55">{{ __('À enregistrer une fois le paiement effectué (hors de la plateforme).') }}</p>
                  <label class="text-xs text-ink/60">{{ __('Mode') }}<select name="mode" class="mt-1 block w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">
                    @foreach (\App\Services\Tenant\ProviderBillingService::MODES as $k => $label)<option value="{{ $k }}">{{ __($label) }}</option>@endforeach</select></label>
                  <label class="text-xs text-ink/60">{{ __('Référence du paiement') }}<input name="payment_reference" required minlength="3" maxlength="60" placeholder="{{ __('N° de virement, de transaction ou de reçu') }}" class="mt-1 block w-full rounded-md border border-ink/15 px-3 py-2 text-sm"></label>
                  <label class="text-xs text-ink/60">{{ __('Date du paiement') }}<input type="date" name="paid_on" required value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="mt-1 block w-full rounded-md border border-ink/15 px-3 py-2 text-sm"></label>
                  <button class="w-full rounded-md bg-pine px-3 py-1.5 text-xs font-medium text-white">{{ __('mxconnect.settlement.pay') }}</button>
                </form>
              @endif
            </div>
          @endif

          {{-- Tiers payant path --}}
          @if (\App\Support\TenantAccess::can('claims.invoice.create'))
          <form method="POST" action="{{ route('claims.invoice.create', $claim) }}" class="mt-4 border-t border-ink/10 pt-3">@csrf
            <select name="provider_id" required class="w-full rounded-md border-ink/20 px-3 py-2 text-sm">
              <option value="">{{ __('mxconnect.prestation.provider') }}…</option>
              @foreach ($careProviders as $cp)<option value="{{ $cp->id }}">{{ $cp->name }}</option>@endforeach
            </select>
            <button class="mt-2 w-full rounded-md border border-pine px-4 py-2 text-sm font-medium text-pine hover:bg-pine hover:text-white transition">{{ __('mxconnect.settlement.create_invoice') }}</button>
          </form>
          @endif

          @foreach ($claim->invoices as $inv)
            <div class="mt-2 rounded-md bg-mist px-3 py-2 text-sm">
              {{ __('mxconnect.settlement.invoice') }} #{{ $inv->id }}: <b>{{ __('mxconnect.settlement.status_'.$inv->status) }}</b> — {{ $currency->format($inv->amount_minor) }}
              @if ($inv->provider_reference)<div class="text-xs text-ink/55">{{ __('Réf. du prestataire : :provider_reference', ['provider_reference' => $inv->provider_reference]) }}</div>@endif
              @if ($inv->supporting_doc_path)
                @if (\App\Support\TenantAccess::can('claims.invoice.document'))<a class="text-xs text-pine underline" href="{{ route('claims.invoice.document', [$claim, $inv]) }}">{{ __('Facture PDF du prestataire') }}</a>
                @else<div class="text-xs text-ink/45">{{ __('Facture PDF reçue (consultable par le gestionnaire des prestations ou le contrôleur)') }}</div>@endif
              @endif
              @if ($inv->reference)<div class="text-xs text-ink/55">{{ __('Facture :reference', ['reference' => $inv->reference]) }}</div>@endif
              {{-- Phase 5 (2026-11-26) : contrôle des lignes et paiement (avec sa référence) se font dans le registre. --}}
              @if (\App\Support\TenantAccess::can('invoices.show'))
                <a href="{{ route('invoices.show', $inv) }}" class="mt-1 block w-full rounded-md border border-pine px-3 py-1.5 text-center text-xs font-medium text-pine">{{ $inv->status === 'paid' || $inv->status === 'rejected' ? __('Voir la facture') : __('Contrôler ou payer la facture') }}</a>
              @endif
            </div>
          @endforeach
        @endif
      </div>

      @if ($claim->status === 'open' && \App\Support\TenantAccess::can('claims.close'))
      <form method="POST" action="{{ route('claims.close', $claim) }}">@csrf
        <button class="w-full rounded-md border border-ink/20 px-4 py-2 text-sm text-ink/60 hover:bg-ink/5">{{ __('mxconnect.claim.close') }}</button>
      </form>
      @endif
    </div>
  </div>
</x-layouts.tenant>
