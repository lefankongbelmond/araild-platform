{{-- Journal des décisions de modération (lot C3b, 2026-12-26). --}}
@php $central = rtrim(config('app.url'), '/'); $targets = ['post' => __('Publication'), 'comment' => __('Commentaire'), 'account' => __('Compte'), 'page' => __('Page'), 'report' => __('Signalement')]; @endphp
<x-layouts.network title="{{ __('Journal de modération') }}">
  <a href="{{ route('network.moderation.index') }}" class="text-sm text-pine hover:underline">{{ __('← Modération') }}</a>
  <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ __('Journal de modération') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Toutes les décisions : équipe MX-CONNECT, mutuelles (signalements qui les concernent) et mesures automatiques. Le journal ne se modifie pas.') }}</p>
  <form method="GET" class="mt-4 flex flex-wrap items-end gap-2 text-sm">
    <label class="block font-medium">{{ __('Décision') }}<select name="action" class="mt-1 block w-full rounded-md border border-ink/15 px-2 py-2"><option value="">{{ __('Toutes') }}</option>@foreach (\App\Models\Social\ModerationLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected($action === $k)>{{ __($v) }}</option>@endforeach</select></label>
    <label class="block font-medium">{{ __('Par') }}<select name="par" class="mt-1 block w-full rounded-md border border-ink/15 px-2 py-2"><option value="">{{ __('Tous') }}</option>@foreach (\App\Models\Social\ModerationLog::ACTORS as $k => $v)<option value="{{ $k }}" @selected($actor === $k)>{{ __($v) }}</option>@endforeach</select></label>
    <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Filtrer') }}</button>
  </form>
  <div class="mt-4 divide-y divide-ink/5 rounded-lg border border-ink/10 bg-white">
    @forelse ($logs as $l)
      <div class="px-4 py-3 text-sm">
        <div class="flex flex-wrap justify-between gap-2">
          <div><b>{{ $l->label() }}</b> <span class="text-ink/60">· {{ $targets[$l->target_type] ?? $l->target_type }} n° {{ $l->target_id }}</span>
            @if ($l->target_type === 'post')<a href="{{ $central }}/publications/{{ $l->target_id }}" target="_blank" rel="noopener" class="text-xs text-pine hover:underline">{{ __('Ouvrir ↗') }}</a>@endif</div>
          <span class="text-xs text-ink/45">{{ $l->created_at?->format('d/m/Y H:i') }}</span>
        </div>
        <p class="mt-1 text-xs text-ink/60">{{ __(\App\Models\Social\ModerationLog::ACTORS[$l->actor_kind] ?? $l->actor_kind) }}@if ($l->actor_name) — {{ $l->actor_name }}@endif @if ($l->report_id)· {{ __('signalement n° :n', ['n' => $l->report_id]) }}@endif</p>
        @if ($l->note)<p class="mt-1 whitespace-pre-line text-ink/80">« {{ $l->note }} »</p>@endif
      </div>
    @empty
      <p class="px-4 py-10 text-center text-sm text-ink/45">{{ __('Aucune décision enregistrée.') }}</p>
    @endforelse
  </div>
  <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.network>
