<x-layouts.social title="{{ __('Événements') }}" active="evenements">
  <div class="mx-row mx-between mx-row--wrap">
    <h1 style="font-size:22px">{{ __('Événements des mutuelles') }}</h1>
    <nav class="mx-segment" style="width:auto" aria-label="{{ __('Période') }}">
      <a href="{{ route('social.events') }}" @class(['is-active' => ! $past])>{{ __('À venir') }}</a>
      <a href="{{ route('social.events', ['periode' => 'passes']) }}" @class(['is-active' => $past])>{{ __('Passés') }}</a>
      @auth('member')<a href="{{ route('social.events.mine') }}">{{ __('Mes inscriptions') }}</a>@endauth
    </nav>
  </div>
  @if ($posts->isEmpty())
    @include('social.partials.empty', ['icon' => 'calendar', 'title' => $past ? __('Aucun événement passé') : __('Aucun événement à venir'), 'text' => __('Les journées de sensibilisation, dépistages et réunions publiés par les mutuelles apparaîtront ici.')])
  @else
    <div class="mx-stack">@include('social.partials.feed')</div>
  @endif
</x-layouts.social>
