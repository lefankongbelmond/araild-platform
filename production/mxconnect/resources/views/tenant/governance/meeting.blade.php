{{-- Une réunion : ordre du jour, tenue (présents, quorum, décisions, procès-verbal) ou annulation (lot P2, 2026-12-11). --}}
<x-layouts.tenant :title="$m->label()">
  @php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; $q = $m->quorumReached(); @endphp
  <x-tenant.hero icon="users" :kicker="$m->body?->name" tone="brand">
    <x-slot:title>{{ $m->label() }}</x-slot:title>
    <x-slot:subtitle>{{ $m->scheduled_at->format('d/m/Y H:i') }} · {{ __(\App\Models\Tenant\GovernanceMeeting::KINDS[$m->kind] ?? $m->kind) }}@if ($m->place) · {{ $m->place }}@endif · {{ $m->statusLabel() }}</x-slot:subtitle>
    <x-slot:actions>@if ($m->body)<a href="{{ route('governance.show', $m->body->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('← :name', ['name' => $m->body->name]) }}</a>@endif</x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
    <section class="rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold text-navy">{{ __('Ordre du jour') }}</h2>
      <p class="mt-2 whitespace-pre-line" style="overflow-wrap:anywhere">{{ $m->agenda }}</p>
      @if ($m->status === 'held')
        <h2 class="mt-5 font-semibold text-navy">{{ __('Compte rendu') }}</h2>
        <p class="mt-2">{{ trans_choice(':count présent|:count présents', (int) $m->attendees_count, ['count' => (int) $m->attendees_count]) }}@if ($m->quorum_required) · {{ __('quorum requis : :count', ['count' => $m->quorum_required]) }} · <b class="{{ $q ? 'text-pine' : 'text-clay' }}">{{ $q ? __('quorum atteint') : __('quorum non atteint') }}</b>@endif</p>
        @if ($m->decisions)<h3 class="mt-3 font-medium">{{ __('Décisions') }}</h3><p class="mt-1 whitespace-pre-line" style="overflow-wrap:anywhere">{{ $m->decisions }}</p>@endif
        @if ($m->minutes_path)<a href="{{ route('governance.meetings.minutes', $m->id) }}" class="mt-3 inline-block rounded-md border border-ink/15 bg-white px-3 py-2 text-pine">{{ __('Télécharger le procès-verbal (PDF)') }}</a>@endif
      @elseif ($m->status === 'cancelled')
        <p class="mt-4 rounded-md bg-mist px-3 py-2">{{ __('Réunion annulée. Motif : :note', ['note' => $m->cancel_note]) }}</p>
      @endif
    </section>

    @if ($canEdit && $m->status !== 'cancelled')
      <div class="space-y-6">
        <form method="POST" action="{{ route('governance.meetings.held', $m->id) }}" enctype="multipart/form-data" class="space-y-3 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
          <h2 class="font-semibold text-navy">{{ $m->status === 'held' ? __('Corriger le compte rendu') : __('Déclarer la réunion tenue') }}</h2>
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block">{{ __('Nombre de présents') }}<input type="number" name="attendees_count" min="0" required value="{{ old('attendees_count', $m->attendees_count) }}" class="{{ $f }}"></label>
            <label class="block">{{ __('Quorum requis (facultatif)') }}<input type="number" name="quorum_required" min="1" value="{{ old('quorum_required', $m->quorum_required) }}" class="{{ $f }}"></label>
          </div>
          <label class="block">{{ __('Décisions prises') }}<textarea name="decisions" rows="5" maxlength="10000" class="{{ $f }}">{{ old('decisions', $m->decisions) }}</textarea></label>
          <label class="block">{{ __('Procès-verbal signé (PDF, 10 Mo au plus)') }}<input type="file" name="minutes" accept="application/pdf" class="mt-1 block w-full min-w-0 text-sm"></label>
          <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button>
        </form>
        @if ($m->status === 'planned')
          <form method="POST" action="{{ route('governance.meetings.cancel', $m->id) }}" class="space-y-2 rounded-lg border border-ink/10 bg-white p-5 text-sm">@csrf
            <label class="block font-medium">{{ __('Annuler la réunion : motif') }}<input name="note" required minlength="5" maxlength="300" class="{{ $f }}"></label>
            <button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm text-clay">{{ __('Annuler la réunion') }}</button>
          </form>
        @endif
      </div>
    @endif
  </div>
</x-layouts.tenant>
