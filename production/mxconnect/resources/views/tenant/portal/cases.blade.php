{{-- Messages et réclamations de l'établissement (lot P1, 2026-12-10). --}}
<x-layouts.tenant :title="__('Messages et réclamations')">
  @include('tenant.portal._head', ['title' => __('Messages et réclamations')])
  <p class="mt-3 text-sm text-ink/60">{{ __('Vos échanges avec la mutuelle, facture par facture. Pour écrire, ouvrez la facture concernée depuis « Mes factures ».') }}</p>
  @if ($threads->isEmpty())
    <p class="mt-6 rounded-lg border border-ink/10 bg-white p-6 text-center text-sm text-ink/55">{{ __('Aucun échange pour le moment.') }}</p>
  @else
    <ul class="mt-6 space-y-3">
      @foreach ($threads as $t)
        <li class="rounded-lg border {{ $t->provider_unread ? 'border-pine/40' : 'border-ink/10' }} bg-white p-4 text-sm">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <a href="{{ route('portal.cases.show', $t->id) }}" class="min-w-0 font-semibold text-navy hover:underline">{{ $t->label() }} · {{ __(\App\Models\Tenant\CaseThread::KINDS[$t->kind] ?? $t->kind) }}</a>
            <span class="text-xs {{ $t->provider_unread ? 'font-semibold text-pine' : 'text-ink/60' }}">{{ $t->statusLabel() }}@if ($t->provider_unread) · {{ __('nouveau') }}@endif</span>
          </div>
          <div class="mt-1 text-xs text-ink/55">{{ __('Facture :invoice', ['invoice' => $invoices[$t->subject_id]?->label() ?? '#' . $t->subject_id]) }} · {{ __('dernier message le :date', ['date' => $t->last_message_at?->format('d/m/Y H:i')]) }}</div>
        </li>
      @endforeach
    </ul>
    <div class="mt-4">{{ $threads->links() }}</div>
  @endif
</x-layouts.tenant>
