{{-- En-tête et messages d'un fil de dossier (commun établissement / mutuelle) — lot P1, 2026-12-10. --}}
@php $tone = ['open' => 'bg-amber-50 text-amber-700', 'answered' => 'bg-leaf-50 text-leaf-700', 'accepted' => 'bg-leaf-50 text-leaf-700', 'rejected' => 'bg-clay/10 text-clay']; @endphp
<section class="mt-4 rounded-lg border border-ink/10 bg-white p-4 text-sm">
  <div class="flex flex-wrap items-start justify-between gap-2">
    <div class="min-w-0">
      <div class="font-semibold text-navy">{{ $t->label() }} · {{ __(\App\Models\Tenant\CaseThread::KINDS[$t->kind] ?? $t->kind) }}</div>
      @if ($t->isDispute())
        <div class="mt-1 text-xs text-ink/60">{{ __('Motif : :reason', ['reason' => __(\App\Models\Tenant\CaseThread::CATEGORIES[$t->category] ?? (string) $t->category)]) }}@if ($t->disputed_minor) · {{ __('Somme contestée : :amount', ['amount' => \App\Support\ProviderNotifier::money((int) $t->disputed_minor)]) }}@endif</div>
      @endif
      @if ($t->decided_at)<div class="mt-1 text-xs text-ink/60">{{ __('Décision du :date', ['date' => $t->decided_at->format('d/m/Y')]) }}@if ($t->decision_note) · {{ $t->decision_note }}@endif</div>@endif
    </div>
    <span class="rounded-full px-2 py-0.5 text-xs {{ $tone[$t->status] ?? 'bg-mist text-ink/60' }}">{{ $t->statusLabel() }}</span>
  </div>
  <ul class="mt-4 space-y-3">
    @foreach ($messages as $m)
      @if ($m->side === 'system')
        <li class="text-center text-xs text-ink/50">{{ $m->created_at?->format('d/m/Y H:i') }} · {{ $m->displayBody() }}</li>
      @else
        @php $mine = $m->side === $side; @endphp
        <li class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
          <div class="min-w-0 rounded-lg px-3 py-2 {{ $mine ? 'bg-leaf-50' : 'bg-mist' }}" style="max-width:min(100%,36rem)">
            <div class="text-xs text-ink/55">{{ $m->side === 'mutual' ? __('Mutuelle') : __('Établissement') }} · {{ $m->author_name }} · {{ $m->created_at?->format('d/m/Y H:i') }}</div>
            <div class="mt-1 whitespace-pre-line" style="overflow-wrap:anywhere">{{ $m->body }}</div>
          </div>
        </li>
      @endif
    @endforeach
  </ul>
</section>
