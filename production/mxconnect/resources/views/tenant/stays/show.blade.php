{{-- Fiche d'un séjour (lot P4, 2026-12-13) : soins rattachés, totaux, chevauchements, corrections. --}}
<x-layouts.tenant :title="__('Séjour :ref', ['ref' => $stay->label()])">
  @php
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $S = ['captured' => __('En attente de validation'), 'validated' => __('Validée'), 'rejected' => __('Rejetée'), 'controlled' => __('Contrôlée')];
  @endphp
  <x-tenant.hero icon="stethoscope" :kicker="__('Hospitalisations')" tone="brand">
    <x-slot:title>{{ $stay->personName() }}</x-slot:title>
    <x-slot:subtitle>{{ $stay->label() }} · {{ $providers[$stay->care_provider_id] ?? '—' }} · {{ $stay->kindLabel() }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('stays.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('← Hospitalisations') }}</a></x-slot:actions>
  </x-tenant.hero>

  @if ($overlaps->isNotEmpty())
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
      <b>{{ __('À vérifier : séjour qui chevauche un autre séjour de la même personne') }}</b>
      <ul class="mt-1 space-y-1">@foreach ($overlaps as $o)<li>@acces('stays.show')<a href="{{ route('stays.show', $o->id) }}" class="underline">{{ $o->label() }}</a>@endacces · {{ $providers[$o->care_provider_id] ?? '—' }} · {{ __('entrée le :date', ['date' => $o->admitted_on->format('d/m/Y')]) }}@if ($o->discharged_on) · {{ __('sortie le :date', ['date' => $o->discharged_on->format('d/m/Y')]) }}@endif</li>@endforeach</ul>
      <p class="mt-1 text-xs">{{ __('Ce signal n’est jamais montré aux établissements.') }}</p>
    </div>
  @endif

  <section class="mt-4 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <div class="flex flex-wrap items-start justify-between gap-2">
      <span class="min-w-0"><span class="text-xs text-ink/55">{{ $stay->member?->member_code }}@if ($stay->dependent_id) · {{ __('ayant droit de :name', ['name' => $stay->member?->last_name . ' ' . $stay->member?->first_name]) }}@endif</span>
        <span class="block">{{ __('entrée le :date', ['date' => $stay->admitted_on->format('d/m/Y')]) }}@if ($stay->discharged_on) · {{ __('sortie le :date', ['date' => $stay->discharged_on->format('d/m/Y')]) }}@endif · {{ trans_choice(':count journée|:count journées', $stay->days(), ['count' => $stay->days()]) }}@if ($stay->emergency) · {{ __('urgence') }}@endif</span></span>
      <span class="rounded-full bg-mist px-3 py-1 text-xs font-semibold {{ $stay->status === 'open' ? 'text-pine' : 'text-ink/60' }}">{{ $stay->statusLabel() }}</span>
    </div>
    @if ($stay->status === 'cancelled' && $stay->cancel_note)<p class="mt-2 text-xs text-clay">{{ __('Motif : :note', ['note' => $stay->cancel_note]) }}</p>@endif
    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div class="rounded-md bg-mist px-3 py-2"><span class="block text-xs text-ink/55">{{ __('Soins déclarés') }}</span><b>{{ $totals['count'] }}</b></div>
      <div class="rounded-md bg-mist px-3 py-2"><span class="block text-xs text-ink/55">{{ __('Total') }}</span><b class="tabular-nums">{{ $currency->format($totals['total']) }}</b></div>
      <div class="rounded-md bg-mist px-3 py-2"><span class="block text-xs text-ink/55">{{ __('Part mutuelle') }}</span><b class="tabular-nums">{{ $currency->format($totals['mutual']) }}</b></div>
      <div class="rounded-md bg-mist px-3 py-2"><span class="block text-xs text-ink/55">{{ __('Part patient') }}</span><b class="tabular-nums">{{ $currency->format($totals['patient']) }}</b></div>
    </div>
  </section>

  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5">
    <h2 class="font-semibold text-navy">{{ __('Soins du séjour') }}</h2>
    @forelse ($prestations as $p)
      <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-ink/5 pt-3 text-sm">
        <span class="min-w-0">{{ $p->care_date?->format('d/m/Y') }} · @acces('capacite.donnees-sante'){{ $p->actType?->label }}@else{{ __('Acte') }}@endacces
          @acces('claims.show')<a href="{{ route('claims.show', $p->care_claim_id) }}" class="text-xs text-pine hover:underline">{{ __('n° :id', ['id' => $p->id]) }}</a>@endacces
          <span class="block text-xs {{ $p->status === 'validated' ? 'text-pine' : ($p->status === 'rejected' ? 'text-clay' : 'text-ink/55') }}">{{ $S[$p->status] ?? $p->status }}</span></span>
        <span class="text-right tabular-nums">{{ $currency->format($p->total_minor) }}<span class="block text-xs text-ink/55">{{ __('mutuelle : :amount', ['amount' => $currency->format($p->mutual_part_minor)]) }}</span></span>
      </div>
    @empty
      <p class="mt-3 text-sm text-ink/55">{{ __('Aucun soin déclaré pour ce séjour.') }}</p>
    @endforelse
  </section>

  @if ($canEdit && $stay->status === 'open')
    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
      <form method="POST" action="{{ route('stays.discharge', $stay->id) }}" class="space-y-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
        <h2 class="font-semibold text-navy">{{ __('Enregistrer la sortie') }}</h2>
        <p class="text-xs text-ink/55">{{ __('Normalement fait par l’établissement : à utiliser pour une correction.') }}</p>
        <label class="block">{{ __('Date de sortie') }}<input type="date" name="discharged_on" required min="{{ $stay->admitted_on->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="{{ $f }}"></label>
        <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer la sortie') }}</button>
      </form>
      @if ($totals['count'] === 0)
        <form method="POST" action="{{ route('stays.cancel', $stay->id) }}" class="space-y-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
          <h2 class="font-semibold text-navy">{{ __('Annuler le séjour (ouvert par erreur)') }}</h2>
          <label class="block">{{ __('Motif') }}<input name="note" required minlength="5" maxlength="300" class="{{ $f }}"></label>
          <button class="rounded-md border border-clay/40 bg-white px-4 py-2 text-sm text-clay">{{ __('Annuler le séjour') }}</button>
        </form>
      @endif
    </div>
  @endif
</x-layouts.tenant>
