<x-layouts.tenant title="{{ __('Dérogations') }}">
  @php
    $f = 'mt-1 w-full rounded-md border-ink/20 px-3 py-2 text-sm';
    $canAsk = \App\Support\TenantAccess::can('derogations.store');
    $canDecide = \App\Support\TenantAccess::can('derogations.approve');
    $tone = ['requested' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-leaf-50 text-leaf-700', 'rejected' => 'bg-mist text-ink/60', 'revoked' => 'bg-mist text-ink/60'];
  @endphp
  <x-tenant.hero icon="shield" kicker="{{ __('Prestations · contrôle « 4 yeux »') }}" tone="amber">
    <x-slot:title>{{ __('Dérogations') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Prise en charge exceptionnelle pour un bénéficiaire : dispense de carence, plafond supplémentaire ou acte exclu accordé. Demandée avec une justification, décidée par une autre personne. La formule n’est jamais modifiée et chaque prestation qui utilise une dérogation en garde la trace.') }}</x-slot:subtitle>
  </x-tenant.hero>

  @if ($errors->any())<div class="mt-4 rounded-lg border border-clay/30 bg-white p-4 text-sm text-clay" role="alert"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-4 lg:col-span-2">
      <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filtrer') }}">
        <a href="{{ route('derogations.index', array_filter(['adherent' => $member?->member_code])) }}" @class(['rounded-full px-3 py-1', 'bg-pine text-white' => ! $status, 'bg-white text-ink/70 ring-1 ring-ink/10' => $status])>{{ __('Toutes') }}</a>
        @foreach (\App\Models\Tenant\CoverageException::STATUSES as $k => $t)
          <a href="{{ route('derogations.index', array_filter(['statut' => $k, 'adherent' => $member?->member_code])) }}" @class(['rounded-full px-3 py-1', 'bg-pine text-white' => $status === $k, 'bg-white text-ink/70 ring-1 ring-ink/10' => $status !== $k])>{{ __($t) }} ({{ $counts[$k] ?? 0 }})</a>
        @endforeach
      </nav>
      @if ($member)<p class="text-sm text-ink/70">{{ __('Adhérent :') }} <b>{{ mb_strtoupper($member->last_name) }} {{ $member->first_name }}</b> ({{ $member->member_code }}) · <a href="{{ route('derogations.index') }}" class="text-pine underline">{{ __('voir toutes') }}</a></p>@endif

      @forelse ($items as $x)
        <article class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
              <b>{{ __(\App\Models\Tenant\CoverageException::KINDS[$x->kind] ?? $x->kind) }}</b>
              <span class="rounded-full px-2 py-0.5 text-xs {{ $tone[$x->status] ?? '' }}">{{ __(\App\Models\Tenant\CoverageException::STATUSES[$x->status] ?? $x->status) }}</span>
              <div class="text-xs text-ink/60">{{ $x->member ? mb_strtoupper($x->member->last_name) . ' ' . $x->member->first_name . ' (' . $x->member->member_code . ')' : '—' }}@if ($x->dependent) · ayant droit : {{ $x->dependent->first_name }}@endif
                · {{ $x->actType?->label ?? $x->category?->label ?? __('toutes les prestations') }}
                @if ($x->amount_minor) · {{ $currency->format($x->amount_minor) }} ({{ __('utilisé :amount', ['amount' => $currency->format($x->used_minor)]) }})@endif
                · {{ $x->valid_to ? __('du :from au :to', ['from' => $x->valid_from?->format('d/m/Y'), 'to' => $x->valid_to->format('d/m/Y')]) : __('à partir du :from', ['from' => $x->valid_from?->format('d/m/Y')]) }}</div>
            </div>
            <span class="text-xs text-ink/45">{{ __('n° :id', ['id' => $x->id]) }}</span>
          </div>
          <p class="mt-2"><span class="text-ink/50">{{ __('Motif :') }}</span> {{ $x->reason }}</p>
          <p class="mt-1 whitespace-pre-line text-ink/70"><span class="text-ink/50">{{ __('Justification :') }}</span> {{ $x->justification }}</p>
          <p class="mt-1 text-xs text-ink/50">{{ __('Demandée par :name le :date', ['name' => $users[$x->requested_by] ?? '?', 'date' => $x->created_at?->format('d/m/Y')]) }}@if ($x->decided_by) · {{ __('décidée par :name le :date', ['name' => $users[$x->decided_by] ?? '?', 'date' => $x->decided_at?->format('d/m/Y')]) }}@endif</p>
          @if ($x->decision_note)<p class="mt-1 whitespace-pre-line text-xs text-ink/60">{{ $x->decision_note }}</p>@endif
          @if ($canDecide && $x->status === 'requested')
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
              <form method="POST" action="{{ route('derogations.approve', $x) }}">@csrf<input name="note" maxlength="500" placeholder="{{ __('Commentaire (facultatif)') }}" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm"><button class="mt-2 rounded-md bg-pine px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy">{{ __('Accorder') }}</button></form>
              <form method="POST" action="{{ route('derogations.reject', $x) }}">@csrf<input name="note" required maxlength="500" placeholder="{{ __('Motif du refus *') }}" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm"><button class="mt-2 rounded-md border border-clay/40 px-3 py-1.5 text-xs font-semibold text-clay hover:bg-mist">{{ __('Refuser') }}</button></form>
            </div>
          @elseif ($canDecide && $x->status === 'approved')
            <details class="mt-2"><summary class="cursor-pointer text-xs font-semibold text-clay">{{ __('Retirer') }}</summary>
              <form method="POST" action="{{ route('derogations.revoke', $x) }}" class="mt-2">@csrf<input name="note" required maxlength="500" placeholder="{{ __('Motif du retrait *') }}" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm"><button class="mt-2 rounded-md border border-clay/40 px-3 py-1.5 text-xs font-semibold text-clay hover:bg-mist">{{ __('Confirmer le retrait') }}</button></form>
            </details>
          @endif
        </article>
      @empty
        <p class="rounded-lg border border-ink/10 bg-white p-8 text-center text-sm text-ink/50">{{ __('Aucune dérogation.') }}</p>
      @endforelse
      {{ $items->links() }}
    </div>

    @if ($canAsk)
      <form method="POST" action="{{ route('derogations.store') }}" class="self-start space-y-3 rounded-lg border border-ink/10 bg-white p-5">@csrf
        <h2 class="font-semibold">{{ __('Demander une dérogation') }}</h2>
        <label class="block text-sm font-medium">{{ __('N° d’adhérent *') }}<input name="member_code" required maxlength="40" value="{{ old('member_code', $member?->member_code) }}" class="{{ $f }}"></label>
        @if ($member && $member->dependents()->exists())
          <label class="block text-sm font-medium">{{ __('Bénéficiaire') }}<select name="dependent_id" class="{{ $f }}"><option value="">{{ __('L’adhérent lui-même') }}</option>@foreach ($member->dependents()->where('status', 'active')->get() as $d)<option value="{{ $d->id }}">{{ $d->first_name }} {{ $d->last_name }}</option>@endforeach</select></label>
        @endif
        <label class="block text-sm font-medium">{{ __('Type *') }}<select name="kind" class="{{ $f }}">@foreach (\App\Models\Tenant\CoverageException::KINDS as $k => $t)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ __($t) }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Catégorie de soins') }}<select name="service_category_id" class="{{ $f }}"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('service_category_id') === $c->id)>{{ $c->label }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('ou acte précis') }}<select name="act_type_id" class="{{ $f }}"><option value="">—</option>@foreach ($acts as $a)<option value="{{ $a->id }}" @selected((int) old('act_type_id') === $a->id)>{{ $a->label }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Montant supplémentaire (:currency)', ['currency' => $currency->code]) }}<input name="amount" inputmode="decimal" value="{{ old('amount') }}" class="{{ $f }}" placeholder="{{ __('Pour un plafond supplémentaire') }}"></label>
        <div class="grid grid-cols-2 gap-2">
          <label class="block text-sm font-medium">{{ __('Du *') }}<input type="date" name="valid_from" required value="{{ old('valid_from', now()->toDateString()) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Au') }}<input type="date" name="valid_to" value="{{ old('valid_to') }}" class="{{ $f }}"></label>
        </div>
        <label class="block text-sm font-medium">{{ __('Motif *') }}<input name="reason" required maxlength="160" value="{{ old('reason') }}" class="{{ $f }}"></label>
        <label class="block text-sm font-medium">{{ __('Justification *') }}<textarea name="justification" required rows="4" maxlength="2000" class="{{ $f }}">{{ old('justification') }}</textarea></label>
        <p class="text-xs text-ink/50">{{ __('N’indiquez aucun diagnostic : seulement le contexte administratif (pièce fournie, avis du médecin-conseil, transfert…).') }}</p>
        <button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Demander') }}</button>
      </form>
    @endif
  </div>
</x-layouts.tenant>
