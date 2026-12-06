{{-- Portail prestataire : ruptures de stock de l'établissement (lot P5, 2026-12-14). --}}
@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm'; @endphp
<x-layouts.tenant title="{{ __('Ruptures de stock') }}">
  @include('tenant.portal._head', ['title' => __('Ruptures de stock')])
  <p class="mt-4 text-sm text-ink/60">{{ __('Signalez à la mutuelle les médicaments de sa liste que vous ne pouvez plus délivrer, puis leur retour en stock. La mutuelle peut ainsi orienter ses adhérents vers une autre pharmacie.') }}</p>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
    <h2 class="font-semibold text-navy">{{ __('Ruptures en cours') }}</h2>
    @forelse ($open as $o)
      <div class="mt-3 border-t border-ink/5 pt-3 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="min-w-0"><b>{{ $o->medicine?->label }}</b>@if ($o->medicine?->presentation) <span class="text-xs text-ink/55">{{ $o->medicine->presentation }}</span>@endif
            <span class="block text-xs text-ink/60">{{ __('depuis le :date', ['date' => $o->started_on->format('d/m/Y')]) }}@if ($o->expected_on) · {{ __('retour prévu le :date', ['date' => $o->expected_on->format('d/m/Y')]) }}@endif @if ($o->isLate())<span class="font-semibold text-amber-700">· {{ __('retour prévu dépassé') }}</span>@endif @if ($o->note)· {{ $o->note }}@endif</span></span>
        </div>
        @if ($portal['declare'] ?? true)
          <div class="mt-2 flex flex-wrap items-end gap-3">
            <form method="POST" action="{{ route('portal.stock.expected', $o->id) }}" class="flex flex-wrap items-end gap-2">@csrf
              <label class="text-xs">{{ __('Retour prévu') }}<input type="date" name="expected_on" min="{{ $o->started_on->toDateString() }}" value="{{ $o->expected_on?->toDateString() }}" class="mt-1 block rounded-md border border-ink/15 px-2 py-1.5 text-sm"></label>
              <button class="rounded-md border border-ink/15 bg-white px-3 py-1.5 text-xs">{{ __('Mettre à jour') }}</button>
            </form>
            <form method="POST" action="{{ route('portal.stock.resolve', $o->id) }}" class="flex flex-wrap items-end gap-2">@csrf
              <label class="text-xs">{{ __('De nouveau disponible le') }}<input type="date" name="ended_on" required min="{{ $o->started_on->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="mt-1 block rounded-md border border-ink/15 px-2 py-1.5 text-sm"></label>
              <button class="rounded-md bg-pine px-3 py-1.5 text-xs font-medium text-white">{{ __('Fin de la rupture') }}</button>
            </form>
          </div>
        @endif
      </div>
    @empty
      <p class="mt-3 text-sm text-ink/55">{{ __('Aucune rupture en cours.') }}</p>
    @endforelse
  </section>

  @if (($portal['declare'] ?? true) && ($portal['act'] ?? false))
    <form method="POST" action="{{ route('portal.stock.store') }}" class="mt-6 space-y-4 rounded-lg border border-ink/10 bg-white p-5">
      @csrf
      <h2 class="font-semibold text-navy">{{ __('Déclarer une rupture de stock') }}</h2>
      <label class="block text-sm font-medium">{{ __('Médicament *') }}
        <select name="medicine_id" required class="{{ $f }}"><option value="">—</option>@foreach ($medicines as $m)<option value="{{ $m->id }}" @selected((int) old('medicine_id') === $m->id)>{{ $m->label }}@if ($m->presentation) — {{ $m->presentation }}@endif</option>@endforeach</select></label>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium">{{ __('En rupture depuis le *') }}<input type="date" name="started_on" required max="{{ now()->toDateString() }}" min="{{ now()->subDays(30)->toDateString() }}" value="{{ old('started_on', now()->toDateString()) }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Retour prévu (facultatif)') }}<input type="date" name="expected_on" value="{{ old('expected_on') }}" class="{{ $f }}"></label>
      </div>
      <label class="block text-sm font-medium">{{ __('Précision (facultatif)') }}<input name="note" maxlength="200" value="{{ old('note') }}" class="{{ $f }}" placeholder="{{ __('Ex. : en attente de livraison du fournisseur') }}"></label>
      <p class="rounded-md bg-mist px-3 py-2 text-xs text-ink/60">{{ __('Aucune information sur un patient. La mutuelle voit la rupture dès son enregistrement.') }}</p>
      <button class="rounded-md bg-pine px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Déclarer la rupture') }}</button>
    </form>
  @endif

  @if ($history->isNotEmpty())
    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Ruptures terminées') }}</h2>
      @foreach ($history as $o)
        <p class="mt-2 text-sm">{{ $o->medicine?->label }} <span class="text-xs text-ink/55">· {{ __('du :from au :to', ['from' => $o->started_on->format('d/m/Y'), 'to' => $o->ended_on?->format('d/m/Y')]) }} · {{ trans_choice(':count jour|:count jours', $o->days(), ['count' => $o->days()]) }}</span></p>
      @endforeach
    </section>
  @endif
</x-layouts.tenant>
