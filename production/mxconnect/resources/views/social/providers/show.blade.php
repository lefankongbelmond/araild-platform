{{-- Fiche publique d'un établissement de soins (lot C3a, 2026-12-25). Aucune donnée de patient. --}}
@php
  $days = \App\Http\Controllers\Provider\EstablishmentController::DAYS;
  $hours = collect((array) ($p->opening_hours ?? []))->filter();
  $place = collect([$p->address, $p->locality, $p->country?->name])->filter()->implode(', ');
@endphp
<x-layouts.social title="{{ $p->name }}" active="etablissements">
  <x-slot:right>
    <section class="mx-card mx-card__pad mx-stack">
      <h2 class="mx-card__title">{{ __('Vous êtes un établissement de soins ?') }}</h2>
      <p class="mx-small mx-muted">{{ __('Depuis l’espace prestataire, cochez « Annuaire public » sur la fiche de l’établissement. Seul un établissement actif et reconnu par une mutuelle apparaît.') }}</p>
      <p><a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('pro.login') }}">{{ __('Espace prestataire') }}</a></p>
    </section>
  </x-slot:right>
  <p style="padding:0 6px"><a class="mx-small" href="{{ route('social.providers') }}">{{ __('← Établissements de soins') }}</a></p>
  <section class="mx-card mx-card__pad mx-stack">
    <div>
      <span class="mx-badge mx-badge--blue">{{ __(\App\Models\Central\CareProvider::TYPES[$p->type] ?? 'Autre') }}</span>
      <h1 style="font-size:22px;margin-top:6px">{{ $p->name }}</h1>
      @if ($place)<p class="mx-small mx-muted"><x-mx.icon name="pin" :size="14"/> {{ $place }}</p>@endif
    </div>
    @if (! empty($p->specialties))<div class="mx-chips" style="flex-wrap:wrap">@foreach ($p->specialties as $s)<span class="mx-chip">{{ $s }}</span>@endforeach</div>@endif
    @if ($p->phone || $p->email || $p->approval_number || ($p->latitude !== null && $p->longitude !== null))
    <dl class="mx-kv">
      @if ($p->phone)<dt>{{ __('Téléphone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->phone) }}">{{ $p->phone }}</a>@if ($p->phone2) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->phone2) }}">{{ $p->phone2 }}</a>@endif</dd>@endif
      @if ($p->email)<dt>{{ __('E-mail') }}</dt><dd><a href="mailto:{{ $p->email }}">{{ $p->email }}</a></dd>@endif
      @if ($p->approval_number)<dt>{{ __('Agrément') }}</dt><dd>{{ $p->approval_number }}@if ($p->approval_expires_on) · {{ __('valable jusqu’au :date', ['date' => $p->approval_expires_on->format('d/m/Y')]) }}@endif</dd>@endif
      @if ($p->latitude !== null && $p->longitude !== null)<dt>{{ __('Plan') }}</dt><dd><a href="https://www.openstreetmap.org/?mlat={{ $p->latitude }}&amp;mlon={{ $p->longitude }}#map=17/{{ $p->latitude }}/{{ $p->longitude }}" target="_blank" rel="noopener nofollow">{{ __('Voir sur la carte ↗') }}</a></dd>@endif
    </dl>
    @endif
    @if ($hours->isNotEmpty())
      <div>
        <h2 class="mx-card__title">{{ __('Horaires') }}</h2>
        <dl class="mx-kv">@foreach ($days as $k => $label)@if ($hours->has($k))<dt>{{ __($label) }}</dt><dd>{{ $hours[$k] }}</dd>@endif @endforeach</dl>
      </div>
    @endif
  </section>

  <section class="mx-card mx-card__pad mx-stack">
    <h2 class="mx-card__title">{{ __('Mutuelles conventionnées') }}</h2>
    @forelse ($mutuals as $m)
      <a class="mx-row" style="gap:10px;align-items:center;color:inherit" href="{{ route('social.mutual', $m->slug) }}"><x-mx.icon name="building" :size="18"/> <span style="font-weight:600">{{ $m->name }}</span>@if ($m->city)<span class="mx-small mx-muted">· {{ $m->city }}</span>@endif</a>
    @empty
      <p class="mx-small mx-muted">{{ __('Aucune convention publiée avec une mutuelle du réseau pour le moment.') }}</p>
    @endforelse
    <p class="mx-xs mx-muted">{{ __('Les conditions de prise en charge (taux, plafonds, accords préalables) dépendent de votre formule : renseignez-vous auprès de votre mutuelle avant les soins.') }}</p>
  </section>
</x-layouts.social>
