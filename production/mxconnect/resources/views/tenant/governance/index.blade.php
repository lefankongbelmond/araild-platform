{{-- Vie institutionnelle : organes, réunions, mandats à renouveler (lot P2, 2026-12-11). --}}
<x-layouts.tenant :title="__('Organes et réunions')">
  @php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; @endphp
  <x-tenant.hero icon="users" :kicker="__('Vie de la mutuelle')" tone="brand">
    <x-slot:title>{{ __('Organes et réunions') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Assemblée générale, conseil d’administration, comité de contrôle : membres et mandats, réunions, décisions et procès-verbaux.') }}</x-slot:subtitle>
    <x-slot:actions>@acces('official-docs.index')<a href="{{ route('official-docs.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Documents officiels') }}</a>@endacces</x-slot:actions>
  </x-tenant.hero>

  @if ($alerts->isNotEmpty())
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
      <b>{{ __('Mandats à renouveler') }}</b>
      <ul class="mt-2 space-y-1">
        @foreach ($alerts as $a)
          <li>{{ $a->person_name }} · {{ $a->roleLabel() }} · {{ $a->body?->name }} — {{ $a->isOverdue() ? __('échéance dépassée depuis le :date', ['date' => $a->ends_on->format('d/m/Y')]) : __('échéance le :date', ['date' => $a->ends_on->format('d/m/Y')]) }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
    <section class="rounded-lg border border-ink/10 bg-white p-5 lg:col-span-2">
      <h2 class="font-semibold text-navy">{{ __('Organes') }}</h2>
      @if ($bodies->isEmpty())
        <p class="mt-3 text-sm text-ink/55">{{ __('Aucun organe enregistré pour le moment.') }}</p>
      @else
        <ul class="mt-3 divide-y divide-ink/5 text-sm">
          @foreach ($bodies as $b)
            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
              <span class="min-w-0"><a href="{{ route('governance.show', $b->id) }}" class="font-semibold text-navy hover:underline">{{ $b->name }}</a>
                <span class="block text-xs text-ink/55">{{ $b->kindLabel() }}@unless ($b->active) · {{ __('inactif') }}@endunless</span></span>
              <span class="text-xs text-ink/60">{{ trans_choice(':count membre en fonction|:count membres en fonction', $b->current_count, ['count' => $b->current_count]) }}</span>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="rounded-lg border border-ink/10 bg-white p-5">
      <h2 class="font-semibold text-navy">{{ __('Prochaines réunions') }}</h2>
      @forelse ($upcoming as $m)
        <a href="{{ route('governance.meetings.show', $m->id) }}" class="mt-3 block rounded-md bg-mist px-3 py-2 text-sm hover:bg-ink/5">
          <b>{{ $m->scheduled_at->format('d/m/Y H:i') }}</b> · {{ $m->body?->name }}<span class="block text-xs text-ink/55">{{ $m->label() }}@if ($m->place) · {{ $m->place }}@endif</span></a>
      @empty
        <p class="mt-3 text-sm text-ink/55">{{ __('Aucune réunion prévue.') }}</p>
      @endforelse
      @if ($recent->isNotEmpty())
        <h3 class="mt-5 text-sm font-semibold text-navy">{{ __('Dernières réunions tenues') }}</h3>
        @foreach ($recent as $m)
          <a href="{{ route('governance.meetings.show', $m->id) }}" class="mt-2 block text-sm text-pine hover:underline">{{ $m->scheduled_at->format('d/m/Y') }} · {{ $m->body?->name }}</a>
        @endforeach
      @endif
    </section>
  </div>

  @if ($canEdit)
    <form method="POST" action="{{ route('governance.bodies.store') }}" class="mt-6 grid gap-3 rounded-lg border border-ink/10 bg-white p-5 text-sm sm:grid-cols-3">@csrf
      <h2 class="font-semibold text-navy sm:col-span-2">{{ __('Ajouter un organe') }}</h2>
      <label class="block font-medium">{{ __('Type') }}<select name="kind" class="{{ $f }}">@foreach (\App\Models\Tenant\GovernanceBody::KINDS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></label>
      <label class="block font-medium">{{ __('Nom') }}<input name="name" required maxlength="160" class="{{ $f }}" placeholder="{{ __('Ex. : Conseil d’administration') }}"></label>
      <label class="block font-medium">{{ __('Description') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="description" maxlength="2000" class="{{ $f }}"></label>
      <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button></div>
    </form>
  @endif
</x-layouts.tenant>
