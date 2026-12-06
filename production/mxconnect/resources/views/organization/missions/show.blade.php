@php
  use App\Models\Central\SupervisionRecommendation;
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
@endphp
<x-layouts.organization title="{{ $mission->reference }}">
  <p><a href="{{ route('org.missions') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Missions de supervision') }}</a></p>
  <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#0B1F3A]">{{ $mission->title }}</h1>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if ($blocker && $mission->isOpen())<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $blocker }}</div>@endif

  @include('supervision._header', ['side' => 'federation'])
  @include('supervision._recommendations', ['side' => 'federation'])

  @if ($canWrite && ! $blocker)
    <x-tenant.panel class="mt-6" :title="__('Ajouter une recommandation')" icon="plus">
      <form method="POST" action="{{ route('org.missions.recommend', $mission->id) }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:px-6">@csrf
        <label class="block text-sm font-medium sm:col-span-2">{{ __('Recommandation') }}<textarea name="body" required minlength="5" maxlength="2000" rows="3" class="{{ $f }}">{{ old('body') }}</textarea></label>
        <label class="block text-sm font-medium">{{ __('Priorité') }}<select name="priority" class="{{ $f }}">@foreach (SupervisionRecommendation::PRIORITIES as $k => $v)<option value="{{ $k }}" @selected(old('priority', 'normal') === $k)>{{ __($v) }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('À réaliser avant le') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input type="date" name="due_on" value="{{ old('due_on') }}" class="{{ $f }}"></label>
        <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Ajouter') }}</button></div>
      </form>
    </x-tenant.panel>
  @endif

  @include('supervision._thread', ['side' => 'federation', 'messageRoute' => 'org.missions.message', 'fileRoute' => 'org.missions.file'])

  @if ($canWrite && $mission->isOpen())
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      @unless ($blocker)
        <x-tenant.panel :title="__('Clôturer la mission')" icon="check">
          <form method="POST" action="{{ route('org.missions.close', $mission->id) }}" class="p-5 sm:px-6">@csrf
            <label class="block text-sm font-medium">{{ __('Conclusions') }}<textarea name="report" required minlength="20" maxlength="8000" rows="4" class="{{ $f }}">{{ old('report') }}</textarea></label>
            <p class="mt-2 text-xs text-ink/50">{{ __('Possible seulement quand toutes les recommandations sont levées ou retirées. Les conclusions sont visibles par la mutuelle.') }}</p>
            <button class="mt-3 rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Clôturer') }}</button>
          </form>
        </x-tenant.panel>
      @endunless
      <x-tenant.panel :title="__('Annuler la mission')" icon="alert">
        <form method="POST" action="{{ route('org.missions.cancel', $mission->id) }}" class="p-5 sm:px-6" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Annuler cette mission ? Elle restera consultable.')) }})">@csrf
          <label class="block text-sm font-medium">{{ __('Motif') }}<input name="note" required minlength="5" maxlength="1000" class="{{ $f }}"></label>
          <button class="mt-3 rounded-md border border-ink/15 px-4 py-2 text-sm text-clay">{{ __('Annuler la mission') }}</button>
        </form>
      </x-tenant.panel>
    </div>
  @endif
</x-layouts.organization>
