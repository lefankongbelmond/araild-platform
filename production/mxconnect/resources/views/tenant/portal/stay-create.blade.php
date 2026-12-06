{{-- Portail prestataire : ouvrir un séjour hospitalier (lot P4, 2026-12-13). Aucun diagnostic demandé. --}}
@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm'; @endphp
<x-layouts.tenant title="{{ __('Ouvrir un séjour') }}">
  @include('tenant.portal._head', ['title' => __('Ouvrir un séjour')])
  <p class="mt-4 text-sm text-ink/60">{{ $member->last_name }} {{ $member->first_name }} · <span class="font-mono">{{ $member->member_code }}</span> {{ __('· droits vérifiés le :date — :name', ['date' => $check->created_at->format('d/m/Y à H:i'), 'name' => $provider->name]) }}</p>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <form method="POST" action="{{ route('portal.stays.store', $check->id) }}" class="mt-6 max-w-2xl space-y-4 rounded-lg border border-ink/10 bg-white p-5">
    @csrf
    <label class="block text-sm font-medium">{{ __('Personne hospitalisée *') }}
      <select name="beneficiary" required class="{{ $f }}">
        <option value="member">{{ __(':last_name :name (adhérent)', ['last_name' => $member->last_name, 'name' => $member->first_name]) }}</option>
        @foreach ($dependents as $d)<option value="{{ $d->id }}" @selected(old('beneficiary', $checkedDependent ?? null) == $d->id)>{{ __(':last_name :name (personne à charge)', ['last_name' => $d->last_name, 'name' => $d->first_name]) }}</option>@endforeach
      </select></label>
    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-medium">{{ __('Type de séjour *') }}
        <select name="kind" class="{{ $f }}">@foreach (\App\Models\Tenant\HospitalStay::KINDS as $k => $l)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ __($l) }}</option>@endforeach</select></label>
      <label class="block text-sm font-medium">{{ __('Date d’entrée *') }}<input type="date" name="admitted_on" required max="{{ now()->toDateString() }}" min="{{ now()->subDays(30)->toDateString() }}" value="{{ old('admitted_on', now()->toDateString()) }}" class="{{ $f }}"></label>
    </div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="emergency" value="1" @checked(old('emergency')) class="mt-1"> {{ __('Admission en urgence') }}</label>
    <p class="rounded-md bg-mist px-3 py-2 text-xs text-ink/60">{{ __('Le séjour regroupe les soins de l’hospitalisation : le plafond « par séjour » de la garantie s’applique à l’ensemble. Vous déclarerez les soins depuis la fiche du séjour, puis la sortie. N’indiquez aucun diagnostic ni motif médical.') }}</p>
    <button class="rounded-md bg-pine px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Ouvrir le séjour') }}</button>
  </form>
</x-layouts.tenant>
