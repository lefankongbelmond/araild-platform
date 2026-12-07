{{-- Annuaire public des établissements de soins (lot C3a, 2026-12-25). --}}
@php $filtered = $f['q'] !== '' || $f['type'] !== '' || $f['ville'] !== ''; @endphp
<x-layouts.social title="{{ __('Établissements de soins') }}" active="etablissements">
  <x-slot:right>
    <section class="mx-card mx-card__pad mx-stack">
      <h2 class="mx-card__title">{{ __('Vous êtes un établissement de soins ?') }}</h2>
      <p class="mx-small mx-muted">{{ __('Depuis l’espace prestataire, cochez « Annuaire public » sur la fiche de l’établissement. Seul un établissement actif et reconnu par une mutuelle apparaît.') }}</p>
      <p><a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('pro.login') }}">{{ __('Espace prestataire') }}</a></p>
    </section>
  </x-slot:right>
  <section class="mx-card mx-card__pad mx-stack">
    <div>
      <h1 style="font-size:22px">{{ __('Établissements de soins') }}</h1>
      <p class="mx-small mx-muted">{{ __('Hôpitaux, centres de santé, pharmacies et laboratoires qui ont choisi de figurer dans l’annuaire, avec les mutuelles qui ont une convention avec eux.') }}</p>
    </div>
    <form method="GET" action="{{ route('social.providers') }}" class="mx-filters" role="search">
      <label class="mx-sr" for="pr-q">{{ __('Mots-clés') }}</label>
      <input class="mx-input" id="pr-q" name="q" value="{{ $f['q'] }}" placeholder="{{ __('Nom, spécialité, quartier…') }}" maxlength="80">
      <label class="mx-sr" for="pr-type">{{ __('Type') }}</label>
      <select class="mx-select" id="pr-type" name="type"><option value="">{{ __('Tous les types') }}</option>@foreach ($types as $k => $v)<option value="{{ $k }}" @selected($f['type'] === $k)>{{ __($v) }}</option>@endforeach</select>
      <label class="mx-sr" for="pr-ville">{{ __('Ville') }}</label>
      <select class="mx-select" id="pr-ville" name="ville"><option value="">{{ __('Toutes les villes') }}</option>@foreach ($cities as $c)<option value="{{ $c }}" @selected($f['ville'] === $c)>{{ $c }}</option>@endforeach</select>
      <div class="mx-row mx-row--wrap" style="grid-column:1/-1"><button class="mx-btn mx-btn--primary mx-btn--sm"><x-mx.icon name="search" :size="16"/> {{ __('Rechercher') }}</button>
        @if ($filtered)<a class="mx-btn mx-btn--ghost mx-btn--sm" href="{{ route('social.providers') }}">{{ __('Effacer les filtres') }}</a>@endif</div>
    </form>
  </section>

  <p class="mx-small mx-muted" style="padding:0 6px">{{ trans_choice(':count établissement|:count établissements', $providers->total(), ['count' => $providers->total()]) }}</p>
  @forelse ($providers as $p)
    <article class="mx-card mx-card__pad">
      <div class="mx-row mx-between" style="gap:10px;align-items:flex-start;flex-wrap:wrap">
        <div style="min-width:0">
          <a href="{{ route('social.provider', $p->id) }}" style="font-weight:650;color:var(--mx-heading);font-size:16px">{{ $p->name }}</a>
          <p class="mx-small mx-muted" style="margin:2px 0 0">{{ __(\App\Models\Central\CareProvider::TYPES[$p->type] ?? 'Autre') }}@if ($p->locality) · {{ $p->locality }}@endif</p>
          @if (! empty($p->specialties))<div class="mx-chips" style="flex-wrap:wrap;margin-top:6px">@foreach (array_slice($p->specialties, 0, 5) as $s)<span class="mx-chip">{{ $s }}</span>@endforeach</div>@endif
        </div>
        @if ($p->mutuals_count)<span class="mx-badge mx-badge--green">{{ trans_choice(':count mutuelle conventionnée|:count mutuelles conventionnées', $p->mutuals_count, ['count' => $p->mutuals_count]) }}</span>@endif
      </div>
    </article>
  @empty
    @include('social.partials.empty', ['icon' => 'heart-pulse', 'title' => __('Aucun établissement trouvé'), 'text' => $filtered ? __('Essayez d’autres mots-clés ou filtres.') : __('Les établissements de soins qui choisissent de figurer dans l’annuaire apparaîtront ici.')])
  @endforelse
  {{ $providers->links('social.partials.pagination') }}
  <p class="mx-xs mx-muted" style="padding:0 6px">{{ __('Les informations sont fournies par chaque établissement. En cas d’urgence, rendez-vous au service d’urgence le plus proche.') }}</p>
</x-layouts.social>
