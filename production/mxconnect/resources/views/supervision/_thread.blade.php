{{-- Échanges et pièces (lot F3). $mission, $side, $canWrite, $blocker, $messageRoute, $fileRoute. --}}
@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; @endphp
<x-tenant.panel class="mt-6" :title="__('Échanges et documents')" icon="message">
  <ul class="space-y-3 px-5 pb-4 sm:px-6">
    @foreach ($mission->messages as $msg)
      @php $mine = $msg->side === $side; @endphp
      <li class="rounded-xl p-3 text-sm {{ $msg->side === 'system' ? 'bg-mist text-ink/60' : ($mine ? 'bg-brand-50' : 'bg-paper') }}">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink/55">
          <span><b class="text-ink/80">{{ match ($msg->side) { 'federation' => __('Fédération'), 'mutual' => __('Mutuelle'), default => __('Information') } }}</b>@if ($msg->author_name) · {{ $msg->author_name }}@endif</span>
          <span>{{ $msg->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <p class="mt-1 whitespace-pre-line">{{ $msg->displayBody() }}</p>
        @if ($msg->attachment_path)
          <a href="{{ route($fileRoute, [$mission->id, $msg->id]) }}" class="mt-2 flex items-center gap-2 rounded-lg border border-ink/10 bg-white px-3 py-1.5 text-xs font-medium text-ink/80 hover:bg-mist"><x-tenant.icon name="file" :size="14"/> <span class="min-w-0 truncate">{{ $msg->attachment_name }}</span> <span class="text-ink/45">({{ max(1, (int) round($msg->attachment_size / 1024)) }} Ko)</span></a>
        @endif
      </li>
    @endforeach
  </ul>
  @if ($canWrite && ! $blocker)
    <form method="POST" action="{{ route($messageRoute, $mission->id) }}" enctype="multipart/form-data" class="border-t border-ink/5 px-5 py-4 sm:px-6">@csrf
      <label class="block text-sm font-medium">{{ __('Votre message') }}<textarea name="body" maxlength="4000" rows="3" class="{{ $f }}">{{ old('body') }}</textarea></label>
      <label class="mt-2 block text-sm">{{ __('Document PDF (facultatif, 10 Mo au plus)') }}<input type="file" name="file" accept="application/pdf" class="mt-1 block w-full min-w-0 text-sm"></label>
      @error('file')<p class="mt-1 text-xs text-clay">{{ $message }}</p>@enderror
      <p class="mt-2 text-xs text-ink/50">{{ $side === 'mutual' ? __('Ne transmettez aucune donnée nominative d’adhérent ni aucune donnée de santé : seulement des documents de gestion.') : __('La mutuelle choisit ce qu’elle transmet. Ne demandez aucune donnée nominative d’adhérent ni aucune donnée de santé.') }}</p>
      <button class="mt-3 rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Envoyer') }}</button>
    </form>
  @endif
</x-tenant.panel>
