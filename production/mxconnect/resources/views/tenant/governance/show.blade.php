{{-- Un organe : membres en fonction, historique, réunions (lot P2, 2026-12-11). --}}
<x-layouts.tenant :title="$body->name">
  @php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; @endphp
  <x-tenant.hero icon="users" :kicker="$body->kindLabel()" tone="brand">
    <x-slot:title>{{ $body->name }}</x-slot:title>
    <x-slot:subtitle>{{ $body->description ?: __('Membres, mandats et réunions de cet organe.') }}@unless ($body->active) · {{ __('inactif') }}@endunless</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('governance.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('← Organes et réunions') }}</a></x-slot:actions>
  </x-tenant.hero>

  <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
    <section class="rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold text-navy">{{ __('Membres en fonction') }}</h2>
      @forelse ($current as $m)
        <div class="mt-3 rounded-md bg-mist px-3 py-2">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <span class="min-w-0"><b>{{ $m->person_name }}</b> · {{ $m->roleLabel() }}@if ($m->member) <span class="font-mono text-xs text-ink/50">{{ $m->member->member_code }}</span>@endif
              <span class="block text-xs text-ink/55">{{ __('depuis le :date', ['date' => $m->started_on->format('d/m/Y')]) }}@if ($m->ends_on) · {{ __('échéance le :date', ['date' => $m->ends_on->format('d/m/Y')]) }}@endif</span></span>
            @if ($m->isOverdue())<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-700">{{ __('échéance dépassée') }}</span>@endif
          </div>
          @if ($canEdit)
            <form method="POST" action="{{ route('governance.mandates.end', $m->id) }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf
              <label class="text-xs">{{ __('Fin du mandat') }}<input type="date" name="ended_on" required max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" class="mt-1 block rounded-md border border-ink/15 bg-white px-2 py-1 text-sm"></label>
              <label class="min-w-0 flex-1 text-xs">{{ __('Motif (facultatif)') }}<input name="end_note" maxlength="300" class="mt-1 block w-full rounded-md border border-ink/15 bg-white px-2 py-1 text-sm"></label>
              <button class="rounded-md border border-ink/15 bg-white px-3 py-1 text-xs text-clay">{{ __('Clore le mandat') }}</button>
            </form>
          @endif
        </div>
      @empty
        <p class="mt-3 text-ink/55">{{ __('Aucun membre en fonction.') }}</p>
      @endforelse

      @if ($canEdit)
        <form method="POST" action="{{ route('governance.mandates.store', $body->id) }}" class="mt-4 grid gap-3 border-t border-ink/10 pt-4 sm:grid-cols-2">@csrf
          <p class="font-medium sm:col-span-2">{{ __('Ajouter un membre') }}</p>
          <label class="block">{{ __('Nom et prénom') }}<input name="person_name" required maxlength="160" value="{{ old('person_name') }}" class="{{ $f }}"></label>
          <label class="block">{{ __('Fonction') }}<select name="role" class="{{ $f }}">@foreach (\App\Models\Tenant\BodyMandate::ROLES as $k => $l)<option value="{{ $k }}" @selected(old('role') === $k)>{{ __($l) }}</option>@endforeach</select></label>
          <label class="block">{{ __('Code adhérent (facultatif)') }}<input name="member_code" maxlength="40" value="{{ old('member_code') }}" class="{{ $f }}"></label>
          <label class="block">{{ __('Début du mandat') }}<input type="date" name="started_on" required value="{{ old('started_on', today()->toDateString()) }}" class="{{ $f }}"></label>
          <label class="block">{{ __('Échéance (facultatif)') }}<input type="date" name="ends_on" value="{{ old('ends_on') }}" class="{{ $f }}"></label>
          <div class="flex items-end"><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button></div>
        </form>
      @endif
    </section>

    <section class="rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold text-navy">{{ __('Réunions') }}</h2>
      @forelse ($meetings as $mt)
        <a href="{{ route('governance.meetings.show', $mt->id) }}" class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md bg-mist px-3 py-2 hover:bg-ink/5">
          <span><b>{{ $mt->scheduled_at->format('d/m/Y H:i') }}</b> · {{ __(\App\Models\Tenant\GovernanceMeeting::KINDS[$mt->kind] ?? $mt->kind) }}</span>
          <span class="text-xs text-ink/60">{{ $mt->label() }} · {{ $mt->statusLabel() }}</span></a>
      @empty
        <p class="mt-3 text-ink/55">{{ __('Aucune réunion enregistrée.') }}</p>
      @endforelse
      @if ($canEdit)
        <form method="POST" action="{{ route('governance.meetings.store', $body->id) }}" class="mt-4 grid gap-3 border-t border-ink/10 pt-4 sm:grid-cols-2">@csrf
          <p class="font-medium sm:col-span-2">{{ __('Prévoir une réunion') }}</p>
          <label class="block">{{ __('Date et heure') }}<input type="datetime-local" name="scheduled_at" required class="{{ $f }}"></label>
          <label class="block">{{ __('Type de session') }}<select name="kind" class="{{ $f }}">@foreach (\App\Models\Tenant\GovernanceMeeting::KINDS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></label>
          <label class="block sm:col-span-2">{{ __('Lieu') }}<input name="place" maxlength="200" class="{{ $f }}"></label>
          <label class="block sm:col-span-2">{{ __('Ordre du jour') }}<textarea name="agenda" rows="4" required maxlength="5000" class="{{ $f }}"></textarea></label>
          <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button></div>
        </form>
      @endif
    </section>
  </div>

  @if ($past->isNotEmpty())
    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold text-navy">{{ __('Anciens mandats') }}</h2>
      <ul class="mt-2 divide-y divide-ink/5">
        @foreach ($past as $m)
          <li class="py-2">{{ $m->person_name }} · {{ $m->roleLabel() }} · {{ __('du :from au :to', ['from' => $m->started_on->format('d/m/Y'), 'to' => $m->ended_on->format('d/m/Y')]) }}@if ($m->end_note) · <span class="text-ink/55">{{ $m->end_note }}</span>@endif</li>
        @endforeach
      </ul>
    </section>
  @endif

  @if ($canEdit)
    <form method="POST" action="{{ route('governance.bodies.update', $body->id) }}" class="mt-6 grid gap-3 rounded-lg border border-ink/10 bg-white p-5 text-sm sm:grid-cols-3">@csrf
      <p class="font-medium" style="grid-column:1/-1">{{ __('Fiche de l’organe') }}</p>
      <label class="block">{{ __('Nom') }}<input name="name" required maxlength="160" value="{{ $body->name }}" class="{{ $f }}"></label>
      <label class="block sm:col-span-2">{{ __('Description') }}<input name="description" maxlength="2000" value="{{ $body->description }}" class="{{ $f }}"></label>
      <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($body->active)> {{ __('Organe actif') }}</label>
      <div><button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm">{{ __('Enregistrer') }}</button></div>
    </form>
  @endif
</x-layouts.tenant>
