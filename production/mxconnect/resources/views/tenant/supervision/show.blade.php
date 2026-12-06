{{-- Mission de supervision, côté mutuelle (lot F3, 2026-12-18). --}}
<x-layouts.tenant :title="$mission->reference">
  <p><a href="{{ route('supervision.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Missions de la fédération') }}</a></p>
  <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#0B1F3A]">{{ $mission->title }}</h1>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if ($blocker && $mission->isOpen())<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $blocker }}</div>@endif
  @include('supervision._header', ['side' => 'mutual'])
  @include('supervision._recommendations', ['side' => 'mutual'])
  @include('supervision._thread', ['side' => 'mutual', 'messageRoute' => 'supervision.reply', 'fileRoute' => 'supervision.file'])
</x-layouts.tenant>
