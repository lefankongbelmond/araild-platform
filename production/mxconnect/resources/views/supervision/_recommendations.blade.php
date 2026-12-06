{{-- Recommandations (lot F3). $mission, $side, $canWrite, $blocker ; routes : 'supervision.respond' (mutuelle) ou 'org.missions.review' (fédération). --}}
@php
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  $tones = ['open' => 'bg-amber-50 text-amber-700', 'in_progress' => 'bg-brand-50 text-brand-700', 'done_declared' => 'bg-brand-50 text-brand-700',
            'closed' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/60'];
  $prio = ['high' => 'text-clay', 'normal' => 'text-ink/60', 'low' => 'text-ink/45'];
@endphp
<x-tenant.panel class="mt-6" :title="__('Recommandations (:count)', ['count' => $mission->recommendations->count()])" icon="check">
  @if ($mission->recommendations->isEmpty())
    <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune recommandation pour l’instant.') }}</p>
  @else
    <ol class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
      @foreach ($mission->recommendations as $r)
        <li class="py-4 text-sm">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-navy px-2 py-0.5 text-xs font-bold text-white">R{{ $r->number }}</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tones[$r->status] ?? 'bg-mist' }}">{{ $r->statusLabel() }}</span>
            <span class="text-xs {{ $prio[$r->priority] ?? '' }}">{{ __('Priorité : :p', ['p' => $r->priorityLabel()]) }}</span>
            @if ($r->due_on)<span class="text-xs {{ $r->isLate() ? 'font-semibold text-clay' : 'text-ink/55' }}">{{ $r->isLate() ? __('Échéance dépassée : :date', ['date' => $r->due_on->format('d/m/Y')]) : __('À réaliser avant le :date', ['date' => $r->due_on->format('d/m/Y')]) }}</span>@endif
          </div>
          <p class="mt-2 whitespace-pre-line">{{ $r->body }}</p>
          @if ($r->mutual_response)
            <div class="mt-2 rounded-xl bg-paper p-3 text-xs"><b>{{ __('Réponse de la mutuelle') }}</b> · {{ $r->responded_at?->format('d/m/Y H:i') }}@if ($r->responded_by_name) · {{ $r->responded_by_name }}@endif
              <p class="mt-1 whitespace-pre-line text-sm text-ink/80">{{ $r->mutual_response }}</p></div>
          @endif
          @if ($r->review_note)<p class="mt-2 text-xs text-ink/60"><b>{{ __('Note de la fédération :') }}</b> {{ $r->review_note }}</p>@endif

          @if ($canWrite && ! $blocker && $side === 'mutual' && $r->isPending())
            <details class="mt-2">
              <summary class="cursor-pointer text-sm font-medium text-pine">{{ __('Répondre à la fédération') }}</summary>
              <form method="POST" action="{{ route('supervision.respond', $r->id) }}" class="mt-2 grid gap-3 sm:grid-cols-3">@csrf
                <label class="block text-sm">{{ __('Où en êtes-vous ?') }}<select name="status" class="{{ $f }}">
                  <option value="in_progress" @selected($r->status !== 'done_declared')>{{ __('En cours de mise en œuvre') }}</option>
                  <option value="done_declared" @selected($r->status === 'done_declared')>{{ __('Réalisée') }}</option></select></label>
                <label class="block text-sm sm:col-span-2">{{ __('Ce qui a été fait ou prévu') }}<textarea name="response" required minlength="5" maxlength="2000" rows="3" class="{{ $f }}">{{ old('response', $r->mutual_response) }}</textarea></label>
                <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Transmettre') }}</button></div>
              </form>
            </details>
          @endif

          @if ($canWrite && $side === 'federation')
            @if (! $blocker && $r->status === 'done_declared')
              <div class="mt-3 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('org.missions.review', $r->id) }}" class="flex min-w-0 flex-1 flex-wrap items-end gap-2">@csrf
                  <input type="hidden" name="decision" value="close">
                  <label class="min-w-0 flex-1 text-xs">{{ __('Note (facultative)') }}<input name="note" maxlength="1000" class="{{ $f }}"></label>
                  <button class="rounded-md bg-pine px-3 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Lever la recommandation') }}</button>
                </form>
                <form method="POST" action="{{ route('org.missions.review', $r->id) }}" class="flex min-w-0 flex-1 flex-wrap items-end gap-2">@csrf
                  <input type="hidden" name="decision" value="reopen">
                  <label class="min-w-0 flex-1 text-xs">{{ __('Motif de la réouverture') }}<input name="note" required minlength="5" maxlength="1000" class="{{ $f }}"></label>
                  <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Rouvrir') }}</button>
                </form>
              </div>
            @endif
            @if ($mission->isOpen() && $r->isPending())
              <details class="mt-2">
                <summary class="cursor-pointer text-xs text-ink/55">{{ __('Retirer cette recommandation') }}</summary>
                <form method="POST" action="{{ route('org.missions.review', $r->id) }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf
                  <input type="hidden" name="decision" value="cancel">
                  <label class="min-w-0 flex-1 text-xs">{{ __('Motif du retrait') }}<input name="note" required minlength="5" maxlength="1000" class="{{ $f }}"></label>
                  <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Retirer') }}</button>
                </form>
              </details>
            @endif
          @endif
        </li>
      @endforeach
    </ol>
  @endif
</x-tenant.panel>
