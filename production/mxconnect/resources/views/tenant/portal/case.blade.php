{{-- Un fil de dossier, côté établissement (lot P1, 2026-12-10). --}}
@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; @endphp
<x-layouts.tenant :title="$t->label()">
  @include('tenant.portal._head', ['title' => $t->label() . ' · ' . __(\App\Models\Tenant\CaseThread::KINDS[$t->kind] ?? $t->kind)])
  <div class="mt-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('portal.cases') }}" class="rounded-md border border-ink/10 bg-white px-3 py-1.5 text-ink/70 hover:bg-mist">{{ __('← Messages et réclamations') }}</a>
    @if ($inv)<a href="{{ route('portal.invoices.show', $inv->id) }}" class="rounded-md border border-ink/10 bg-white px-3 py-1.5 text-pine hover:bg-mist">{{ __('Facture :invoice', ['invoice' => $inv->label()]) }}</a>@endif
  </div>
  @include('tenant.cases._thread', ['side' => 'provider'])

  @if ($t->isActive() && \App\Support\TenantAccess::can('portal.cases.reply'))
    <form method="POST" action="{{ route('portal.cases.reply', $t->id) }}" class="mt-4 space-y-2 rounded-lg border border-ink/10 bg-white p-4 text-sm">@csrf
      <label class="block font-medium">{{ __('Votre message') }}<textarea name="body" rows="3" required maxlength="4000" class="{{ $f }}">{{ old('body') }}</textarea></label>
      <p class="text-xs text-ink/55">{{ __('N’écrivez aucune information médicale : indiquez seulement les références (facture, n° de prestation, date des soins).') }}</p>
      <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Envoyer') }}</button>
    </form>
    @if ($t->isDispute() && \App\Support\TenantAccess::can('portal.cases.withdraw'))
      <form method="POST" action="{{ route('portal.cases.withdraw', $t->id) }}" class="mt-3" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Retirer cette réclamation ?')) }})">@csrf
        <button class="text-sm text-clay hover:underline">{{ __('Retirer la réclamation') }}</button>
      </form>
    @endif
  @endif
</x-layouts.tenant>
