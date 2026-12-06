@php
  use App\Models\Central\SupervisionMission;
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm';
  $tones = ['open' => 'bg-leaf-50 text-leaf-700', 'closed' => 'bg-mist text-ink/70', 'cancelled' => 'bg-clay/10 text-clay'];
@endphp
<x-layouts.organization title="{{ __('Missions de supervision') }}">
  <x-tenant.hero icon="shield" kicker="{{ $org->typeLabel() }}" tone="teal">
    <x-slot:title>{{ __('Missions de supervision') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Ouvrez une mission auprès d’une mutuelle affiliée, échangez des documents, émettez des recommandations et suivez-les jusqu’à la clôture. La mutuelle répond depuis son back-office.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="mt-6 flex flex-wrap gap-2 text-sm">
    @foreach (['' => __('Toutes'), 'open' => __('En cours'), 'closed' => __('Clôturées'), 'cancelled' => __('Annulées')] as $k => $label)
      <a href="{{ route('org.missions', $k ? ['statut' => $k] : []) }}" class="rounded-full px-3 py-1.5 {{ ($status ?? '') === $k ? 'bg-navy text-white' : 'border border-ink/10 bg-white text-ink/70 hover:bg-mist' }}">{{ $label }}</a>
    @endforeach
  </div>

  <x-tenant.panel class="mt-4" :title="__('Missions (:count)', ['count' => $missions->total()])" icon="shield">
    @if ($missions->isEmpty())
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune mission pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($missions as $m)
          <li class="py-3 text-sm">
            <a href="{{ route('org.missions.show', $m->id) }}" class="flex flex-wrap items-start justify-between gap-2 hover:text-pine">
              <span class="min-w-0"><b>{{ $m->title }}</b>
                <span class="block text-xs text-ink/55">{{ $m->reference }} · {{ $m->mutual?->name }} · {{ $m->themeLabel() }}</span></span>
              <span class="flex flex-wrap items-center gap-2 text-xs">
                @if ($m->federation_unread)<span class="rounded-full bg-clay px-2 py-0.5 font-bold text-white">{{ trans_choice(':count nouveauté|:count nouveautés', $m->federation_unread, ['count' => $m->federation_unread]) }}</span>@endif
                @if ($m->pending_count)<span class="text-ink/55">{{ trans_choice(':count recommandation en attente|:count recommandations en attente', $m->pending_count, ['count' => $m->pending_count]) }}</span>@endif
                <span class="rounded-full px-2 py-0.5 {{ $tones[$m->status] ?? 'bg-mist' }}">{{ $m->statusLabel() }}</span>
              </span>
            </a>
          </li>
        @endforeach
      </ul>
      <div class="px-5 pb-4 sm:px-6">{{ $missions->links() }}</div>
    @endif
  </x-tenant.panel>

  @if ($canWrite)
    <x-tenant.panel class="mt-6" :title="__('Ouvrir une mission')" icon="plus">
      @if ($mutuals->isEmpty())
        <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune mutuelle n’est affiliée à votre fédération pour l’instant : une mission ne s’ouvre qu’auprès d’une mutuelle dont l’affiliation est en vigueur.') }}</p>
      @else
        <form method="POST" action="{{ route('org.missions.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Mutuelle') }}<select name="mutual_id" required class="{{ $f }}">@foreach ($mutuals as $mu)<option value="{{ $mu->id }}" @selected(old('mutual_id') === $mu->id)>{{ $mu->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('Thème') }}<select name="theme" required class="{{ $f }}">@foreach (SupervisionMission::THEMES as $k => $v)<option value="{{ $k }}" @selected(old('theme') === $k)>{{ __($v) }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Intitulé') }}<input name="title" required minlength="5" maxlength="180" value="{{ old('title') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Objet de la mission') }}<textarea name="objective" required minlength="10" maxlength="4000" rows="4" class="{{ $f }}">{{ old('objective') }}</textarea></label>
          <label class="block text-sm font-medium">{{ __('Début prévu') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input type="date" name="planned_from" value="{{ old('planned_from') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Fin prévue') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input type="date" name="planned_to" value="{{ old('planned_to') }}" class="{{ $f }}"></label>
          <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Ouvrir la mission') }}</button>
            <p class="mt-2 text-xs text-ink/50">{{ __('La mutuelle voit la mission dans son back-office (Vie de la mutuelle → Missions de la fédération). Elle choisit ce qu’elle transmet.') }}</p></div>
        </form>
      @endif
    </x-tenant.panel>
  @endif
</x-layouts.organization>
