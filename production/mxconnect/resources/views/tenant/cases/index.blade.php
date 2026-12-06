{{-- Messages et réclamations des établissements, côté mutuelle (lot P1, 2026-12-10). --}}
<x-layouts.tenant :title="__('Messages des établissements')">
  @php $tabs = ['active' => __('En cours'), 'unread' => __('Non lus (:count)', ['count' => $unread]), 'disputes' => __('Réclamations'), 'all' => __('Tous')]; @endphp
  <x-tenant.hero icon="message" :kicker="__('Facturation et finances')" tone="brand">
    <x-slot:title>{{ __('Messages des établissements') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Questions et réclamations des établissements de soins sur leurs factures. Une réclamation se termine par votre décision motivée.') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('invoices.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Factures des prestataires') }}</a></x-slot:actions>
  </x-tenant.hero>
  <div class="mt-4 flex flex-wrap gap-2 text-sm">
    @foreach ($tabs as $k => $label)
      <a href="{{ route('cases.index', ['voir' => $k]) }}" class="rounded-full px-3 py-1.5 {{ $filter === $k ? 'bg-navy text-white' : 'border border-ink/10 bg-white text-ink/70' }}">{{ $label }}</a>
    @endforeach
  </div>
  @if ($threads->isEmpty())
    <p class="mt-6 rounded-lg border border-ink/10 bg-white p-6 text-center text-sm text-ink/55">{{ __('Aucun échange dans cette liste.') }}</p>
  @else
    <ul class="mt-4 space-y-3">
      @foreach ($threads as $t)
        <li class="rounded-lg border {{ $t->mutual_unread ? 'border-pine/40' : 'border-ink/10' }} bg-white p-4 text-sm">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <a href="{{ route('cases.show', $t->id) }}" class="min-w-0 font-semibold text-navy hover:underline">{{ $t->label() }} · {{ __(\App\Models\Tenant\CaseThread::KINDS[$t->kind] ?? $t->kind) }}</a>
            <span class="text-xs {{ $t->mutual_unread ? 'font-semibold text-pine' : 'text-ink/60' }}">{{ $t->statusLabel() }}@if ($t->mutual_unread) · {{ __('nouveau') }}@endif</span>
          </div>
          <div class="mt-1 text-xs text-ink/55">{{ $providers[$t->care_provider_id] ?? '—' }} · {{ __('Facture :invoice', ['invoice' => $invoices[$t->subject_id]?->label() ?? '#' . $t->subject_id]) }} · {{ __('dernier message le :date', ['date' => $t->last_message_at?->format('d/m/Y H:i')]) }}</div>
        </li>
      @endforeach
    </ul>
    <div class="mt-4">{{ $threads->links() }}</div>
  @endif
</x-layouts.tenant>
