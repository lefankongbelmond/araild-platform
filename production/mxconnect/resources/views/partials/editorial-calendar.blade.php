{{--
  Lot N6 (2027-01-09) : calendrier éditorial d'un mois, commun au back-office des mutuelles et aux pages de membres.
  Paramètres : $cal (EditorialService::calendar), $calUrl (fn(array $query): string), $selected (AAAA-MM-JJ ou null).
  Styles autonomes (préfixe .mxcal) : la vue est servie avec deux feuilles de style différentes.
--}}
@php
  $ES = \App\Services\Social\EditorialService::class;
  $month = $cal['month'];
  $first = $month->copy()->startOfMonth();
  $gridStart = $first->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
  $gridEnd = $first->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
  $today = now()->toDateString();
  $prev = $first->copy()->subMonth()->format('Y-m');
  $next = $first->copy()->addMonth()->format('Y-m');
  $colors = ['proposed' => '#E07B24', 'approved' => '#2F6FDB', 'published' => '#2E9E4F', 'failed' => '#C62828', 'outside' => '#8A94A6'];
  $labels = array_map('__', $ES::CALENDAR_STATUSES);
  $sel = $selected && isset($cal['days']) && str_starts_with($selected, $first->format('Y-m')) ? $selected : null;
  $postUrl = fn ($id) => rtrim((string) config('app.url'), '/') . '/publications/' . $id;
@endphp
<style>
  .mxcal{--mxcal-line:rgba(15,46,43,.10);font-size:14px}
  .mxcal__head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px}
  .mxcal__nav{display:flex;gap:6px;align-items:center}
  .mxcal__arrow{display:inline-block}
  .mxcal__nav a{display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 10px;border:1px solid var(--mxcal-line);border-radius:999px;color:inherit;text-decoration:none;font-weight:600}
  [dir=rtl] .mxcal__arrow{transform:scaleX(-1)}
  .mxcal__title{font-weight:700;font-size:16px;text-transform:capitalize}
  .mxcal__grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}
  .mxcal__dow{font-size:11px;font-weight:700;text-align:center;opacity:.6;text-transform:uppercase;padding:2px 0}
  .mxcal__day{display:flex;flex-direction:column;gap:4px;min-height:58px;padding:5px;border:1px solid var(--mxcal-line);border-radius:10px;color:inherit;text-decoration:none;min-width:0}
  .mxcal__day:hover{border-color:#2F6FDB}
  .mxcal__day.is-out{opacity:.35}
  .mxcal__day.is-today{border-color:#2E9E4F;box-shadow:inset 0 0 0 1px #2E9E4F}
  .mxcal__day.is-sel{background:rgba(47,111,219,.08);border-color:#2F6FDB}
  .mxcal__num{font-size:12px;font-weight:700}
  .mxcal__dots{display:flex;flex-wrap:wrap;gap:3px}
  .mxcal__dot{display:inline-flex;align-items:center;gap:2px;font-size:10px;font-weight:700;line-height:1}
  .mxcal__dot i{display:inline-block;width:8px;height:8px;border-radius:50%}
  .mxcal__legend{display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;font-size:12px;opacity:.85}
  .mxcal__legend span{display:inline-flex;align-items:center;gap:5px}
  .mxcal__legend i{display:inline-block;width:9px;height:9px;border-radius:50%}
  .mxcal__list{margin-top:14px;border-top:1px solid var(--mxcal-line);padding-top:12px}
  .mxcal__item{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--mxcal-line);min-width:0}
  .mxcal__item:last-child{border-bottom:0}
  .mxcal__time{font-weight:700;font-size:13px;min-width:44px}
  .mxcal__body{min-width:0;flex:1;overflow-wrap:anywhere}
  .mxcal__tag{display:inline-block;font-size:11px;font-weight:700;color:#fff;border-radius:999px;padding:2px 8px;margin-inline-end:6px}
  .mxcal__links{display:flex;gap:12px;flex-wrap:wrap;margin-top:4px;font-size:12px}
  .mxcal__links a,.mxcal__add{color:#2F6FDB;font-weight:600}
  @media (max-width:480px){.mxcal__day{min-height:44px;padding:3px;border-radius:8px}.mxcal__dot{font-size:9px}.mxcal__dot i{width:6px;height:6px}}
</style>
<div class="mxcal" id="calendrier">
  <div class="mxcal__head">
    <span class="mxcal__title">{{ $first->translatedFormat('F Y') }}</span>
    <span class="mxcal__nav">
      <a href="{{ $calUrl(['mois' => $prev]) }}#calendrier" aria-label="{{ __('Mois précédent') }}" rel="nofollow"><span class="mxcal__arrow" aria-hidden="true">‹</span></a>
      <a href="{{ $calUrl([]) }}#calendrier">{{ __('Aujourd’hui') }}</a>
      <a href="{{ $calUrl(['mois' => $next]) }}#calendrier" aria-label="{{ __('Mois suivant') }}" rel="nofollow"><span class="mxcal__arrow" aria-hidden="true">›</span></a>
    </span>
  </div>
  <div class="mxcal__grid" role="grid" aria-label="{{ __('Calendrier éditorial') }}">
    @for ($d = $gridStart->copy(); $d->lte($gridStart->copy()->addDays(6)); $d->addDay())
      <div class="mxcal__dow" aria-hidden="true">{{ $d->translatedFormat('D') }}</div>
    @endfor
    @for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay())
      @php
        $key = $d->toDateString();
        $items = $cal['days'][$key] ?? [];
        $byStatus = collect($items)->countBy('status');
        $label = $d->translatedFormat('l j F') . ($items ? ' · ' . trans_choice(':count publication|:count publications', count($items), ['count' => count($items)]) : '');
      @endphp
      <a role="gridcell" href="{{ $calUrl(['mois' => $first->format('Y-m'), 'jour' => $key]) }}#jour" aria-label="{{ $label }}" rel="nofollow"
         @class(['mxcal__day', 'is-out' => $d->month !== $first->month, 'is-today' => $key === $today, 'is-sel' => $key === $sel])>
        <span class="mxcal__num">{{ $d->day }}</span>
        @if ($items)
          <span class="mxcal__dots">@foreach ($colors as $st => $c)@if ($byStatus[$st] ?? 0)<span class="mxcal__dot" title="{{ $labels[$st] }}"><i style="background:{{ $c }}"></i>{{ $byStatus[$st] }}</span>@endif @endforeach</span>
        @endif
      </a>
    @endfor
  </div>
  <div class="mxcal__legend">@foreach ($colors as $st => $c)<span><i style="background:{{ $c }}"></i>{{ $labels[$st] }} ({{ $cal['counts'][$st] ?? 0 }})</span>@endforeach</div>

  @if ($sel)
    @php $dayItems = $cal['days'][$sel] ?? []; $selDate = \Carbon\Carbon::parse($sel); @endphp
    <div class="mxcal__list" id="jour">
      <div class="mxcal__head" style="margin-bottom:4px">
        <b>{{ $selDate->translatedFormat('l j F Y') }}</b>
        @if ($sel >= $today)<a class="mxcal__add" href="{{ $calUrl(['mois' => $first->format('Y-m'), 'jour' => $sel, 'date' => $sel]) }}#edition">{{ __('+ Programmer ce jour') }}</a>@endif
      </div>
      @forelse ($dayItems as $it)
        <div class="mxcal__item">
          <span class="mxcal__time">{{ $it['time'] }}</span>
          <div class="mxcal__body">
            <span class="mxcal__tag" style="background:{{ $colors[$it['status']] }}">{{ $labels[$it['status']] }}</span>{{ $it['body'] }}
            @if ($it['photos']) <span style="opacity:.7">· {{ trans_choice(':count photo|:count photos', $it['photos'], ['count' => $it['photos']]) }}</span>@endif
            <div class="mxcal__links">
              @if ($it['post_id'])<a href="{{ $postUrl($it['post_id']) }}" target="_blank" rel="noopener">{{ __('Voir la publication') }}</a>@endif
              @if ($it['id'] && in_array($it['status'], ['proposed', 'approved'], true))<a href="{{ $calUrl(['mois' => $first->format('Y-m'), 'jour' => $sel, 'modifier' => $it['id']]) }}#edition">{{ $it['status'] === 'proposed' ? __('Corriger') : __('Modifier') }}</a>@endif
            </div>
          </div>
        </div>
      @empty
        <p style="opacity:.7;margin:6px 0">{{ __('Aucune publication ce jour-là.') }}</p>
      @endforelse
    </div>
  @endif
</div>
