{{-- Portail prestataire : séjours de l'établissement (lot P4, 2026-12-13). --}}
@php $tabs = ['open' => __('En cours'), 'discharged' => __('Sortie enregistrée'), 'cancelled' => __('Annulés'), 'all' => __('Tous')]; @endphp
<x-layouts.tenant title="{{ __('Hospitalisations') }}">
  @include('tenant.portal._head', ['title' => __('Hospitalisations')])
  <p class="mt-4 text-sm text-ink/60">{{ __('Pour ouvrir un séjour, vérifiez d’abord les droits du patient, puis choisissez « Ouvrir un séjour (hospitalisation) ».') }} <a href="{{ route('portal.index') }}" class="font-semibold text-pine hover:underline">{{ __('Vérifier les droits') }}</a></p>

  <div class="mt-4 flex flex-wrap gap-2 text-sm">
    @foreach ($tabs as $k => $l)<a href="{{ route('portal.stays', ['statut' => $k]) }}" class="rounded-md px-3 py-1.5 {{ $status === $k ? 'bg-pine text-white' : 'border border-ink/10 bg-white text-ink/70' }}">{{ $l }}@if ($k === 'open') ({{ $openCount }})@endif</a>@endforeach
  </div>

  <ul class="mt-4 divide-y divide-ink/5 rounded-lg border border-ink/10 bg-white text-sm">
    @forelse ($stays as $s)
      <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
        <span class="min-w-0"><a href="{{ route('portal.stays.show', $s->id) }}" class="font-semibold text-navy hover:underline">{{ $s->personName() }}</a>
          <span class="block text-xs text-ink/55">{{ $s->label() }} · {{ $s->kindLabel() }} · {{ __('entrée le :date', ['date' => $s->admitted_on->format('d/m/Y')]) }}@if ($s->discharged_on) · {{ __('sortie le :date', ['date' => $s->discharged_on->format('d/m/Y')]) }}@endif</span></span>
        <span class="text-xs {{ $s->status === 'open' ? 'text-pine' : 'text-ink/55' }}">{{ $s->statusLabel() }}@if ($s->emergency) · {{ __('urgence') }}@endif</span>
      </li>
    @empty
      <li class="px-4 py-10 text-center text-ink/45">{{ __('Aucun séjour.') }}</li>
    @endforelse
  </ul>
  <div class="mt-4">{{ $stays->links() }}</div>
</x-layouts.tenant>
