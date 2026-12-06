{{-- Portail prestataire : fiche d'un séjour, soins rattachés, sortie (lot P4, 2026-12-13). --}}
@php
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm';
  $S = ['captured' => __('En attente de validation'), 'validated' => __('Validée'), 'rejected' => __('Rejetée'), 'controlled' => __('Contrôlée')];
  $maxDate = ($stay->discharged_on ?? now())->toDateString();
@endphp
<x-layouts.tenant title="{{ __('Séjour :ref', ['ref' => $stay->label()]) }}">
  @include('tenant.portal._head', ['title' => __('Séjour :ref', ['ref' => $stay->label()])])
  <p class="mt-4"><a href="{{ route('portal.stays') }}" class="text-sm text-pine hover:underline">{{ __('← Hospitalisations') }}</a></p>

  <section class="mt-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div class="min-w-0"><b class="text-navy">{{ $stay->personName() }}</b> <span class="text-xs text-ink/55">{{ $stay->member?->member_code }}@if ($stay->dependent_id) · {{ __('à charge de :last_name :name', ['last_name' => $stay->member?->last_name, 'name' => $stay->member?->first_name]) }}@endif</span>
        <span class="block text-xs text-ink/60">{{ $stay->kindLabel() }} · {{ __('entrée le :date', ['date' => $stay->admitted_on->format('d/m/Y')]) }}@if ($stay->discharged_on) · {{ __('sortie le :date', ['date' => $stay->discharged_on->format('d/m/Y')]) }}@endif · {{ trans_choice(':count journée|:count journées', $stay->days(), ['count' => $stay->days()]) }}@if ($stay->emergency) · {{ __('urgence') }}@endif</span></div>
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
        <span class="min-w-0">{{ $p->care_date?->format('d/m/Y') }} · {{ $p->actType?->label }} <span class="text-xs text-ink/50">{{ __('n° :id', ['id' => $p->id]) }}</span>
          <span class="block text-xs {{ $p->status === 'validated' ? 'text-pine' : ($p->status === 'rejected' ? 'text-clay' : 'text-ink/55') }}">{{ $S[$p->status] ?? $p->status }}@if ($p->status === 'rejected' && $p->decision_note) · {{ __('Motif : :note', ['note' => $p->decision_note]) }}@endif</span></span>
        <span class="text-right tabular-nums">{{ $currency->format($p->total_minor) }}<span class="block text-xs text-ink/55">{{ __('mutuelle : :amount', ['amount' => $currency->format($p->mutual_part_minor)]) }}</span></span>
      </div>
    @empty
      <p class="mt-3 text-sm text-ink/55">{{ __('Aucun soin déclaré pour ce séjour.') }}</p>
    @endforelse
  </section>

  @if ($canAct && ($portal['act'] ?? false))
    @if ($declareProblem)
      <p class="mt-6 rounded-md bg-mist px-4 py-3 text-sm text-ink/70">{{ $declareProblem }}</p>
    @else
      @if (session('rights_block'))
        <div class="mt-6 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><b>{{ __('Prise en charge refusée :') }}</b>
          <ul class="mt-1 list-disc pl-5">@foreach (session('rights_block') as $r)<li>{{ __('mxconnect.rights.'.$r) }}</li>@endforeach</ul></div>
      @endif
      @if (session('duplicate_of'))
        <div class="mt-6 rounded-md border border-clay/30 bg-amber-50 px-4 py-3 text-sm text-ink" role="alert"><b>{{ __('Déclaration peut-être en double.') }}</b>
          {{ __('Votre établissement a déjà déclaré pour cette personne le même acte à la même date (prise en charge n° :value). S’il s’agit bien d’un second acte réellement réalisé, cochez la case ci-dessous et déclarez de nouveau. La mutuelle en sera informée pour contrôle.', ['value' => session('duplicate_of')]) }}</div>
      @endif
      @if ($errors->any())<div class="mt-6 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      <form method="POST" action="{{ route('portal.stays.declare', $stay->id) }}" class="mt-6 space-y-4 rounded-lg border border-ink/10 bg-white p-5">
        @csrf
        <h2 class="font-semibold text-navy">{{ __('Déclarer des soins pour ce séjour') }}</h2>
        <label class="block text-sm font-medium">{{ __('Acte *') }}
          <select name="act_type_id" required class="{{ $f }}"><option value="">—</option>@foreach ($acts as $a)<option value="{{ $a->id }}" @selected((int) old('act_type_id') === $a->id)>{{ $a->label }}</option>@endforeach</select></label>
        <div class="grid gap-4 sm:grid-cols-2">
          <label class="block text-sm font-medium">{{ __('Date des soins *') }}<input type="date" name="care_date" required min="{{ $stay->admitted_on->toDateString() }}" max="{{ $maxDate }}" value="{{ old('care_date', $maxDate) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Montant total des soins (:currency) *', ['currency' => $currency->code]) }}<input name="total" required inputmode="decimal" maxlength="20" value="{{ old('total') }}" class="{{ $f }}" placeholder="{{ __('Ex. 15 000') }}"></label>
        </div>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accident" value="1" @checked(old('accident')) class="mt-1"> {{ __('Accident') }}</label>
        @if (session('duplicate_of'))
          <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_distinct" value="1" required class="mt-1"> {{ __('Je confirme qu’il s’agit d’un acte distinct, réellement réalisé, et non d’une seconde saisie de la prise en charge n° :value.', ['value' => session('duplicate_of')]) }}</label>
        @endif
        <p class="rounded-md bg-mist px-3 py-2 text-xs text-ink/60">{{ __('Les soins sont rattachés à ce séjour : le plafond « par séjour » de la garantie s’applique à leur ensemble. N’indiquez aucun diagnostic.') }}</p>
        <button class="rounded-md bg-pine px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ session('duplicate_of') ? __('Déclarer quand même') : __('Déclarer') }}</button>
      </form>
    @endif
  @endif

  @if ($canAct && $stay->status === 'open')
    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
      <form method="POST" action="{{ route('portal.stays.discharge', $stay->id) }}" class="space-y-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
        <h2 class="font-semibold text-navy">{{ __('Enregistrer la sortie') }}</h2>
        <label class="block">{{ __('Date de sortie') }}<input type="date" name="discharged_on" required min="{{ $stay->admitted_on->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ $stay->kind === 'day' ? $stay->admitted_on->toDateString() : now()->toDateString() }}" class="{{ $f }}"></label>
        <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer la sortie') }}</button>
      </form>
      @if ($totals['count'] === 0)
        <form method="POST" action="{{ route('portal.stays.cancel', $stay->id) }}" class="space-y-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
          <h2 class="font-semibold text-navy">{{ __('Annuler le séjour (ouvert par erreur)') }}</h2>
          <label class="block">{{ __('Motif') }}<input name="note" required minlength="5" maxlength="300" class="{{ $f }}"></label>
          <button class="rounded-md border border-clay/40 bg-white px-4 py-2 text-sm text-clay">{{ __('Annuler le séjour') }}</button>
        </form>
      @endif
    </div>
  @endif
</x-layouts.tenant>
