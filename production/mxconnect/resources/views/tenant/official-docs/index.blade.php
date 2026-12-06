{{-- Documents officiels de la mutuelle, versionnés (lot P2, 2026-12-11). --}}
<x-layouts.tenant :title="__('Documents officiels')">
  @php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; $size = fn ($b) => $b < 102400 ? max(1, (int) ceil($b / 1024)) . ' Ko' : number_format($b / 1048576, 1, ',', ' ') . ' Mo'; @endphp
  <x-tenant.hero icon="file" :kicker="__('Vie de la mutuelle')" tone="brand">
    <x-slot:title>{{ __('Documents officiels') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Statuts, règlement intérieur, agrément, rapports : toujours la version en vigueur, les anciennes restent archivées.') }}</x-slot:subtitle>
    <x-slot:actions>
      <a href="{{ route('official-docs.index', $archived ? [] : ['archives' => 1]) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ $archived ? __('Versions en vigueur') : __('Versions archivées') }}</a>
    </x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  @if ($docs->isEmpty())
    <p class="mt-6 rounded-lg border border-ink/10 bg-white p-6 text-center text-sm text-ink/55">{{ $archived ? __('Aucune version archivée.') : __('Aucun document pour le moment.') }}</p>
  @else
    @foreach ($docs as $cat => $list)
      <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
        <h2 class="font-semibold text-navy">{{ __(\App\Models\Tenant\OfficialDocument::CATEGORIES[$cat] ?? $cat) }}</h2>
        <ul class="mt-2 divide-y divide-ink/5">
          @foreach ($list as $d)
            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
              <span class="min-w-0"><b>{{ $d->title }}</b>@if ($d->version_label) · {{ __('version :version', ['version' => $d->version_label]) }}@endif
                <span class="block text-xs text-ink/55">@if ($d->effective_on){{ __('en vigueur depuis le :date', ['date' => $d->effective_on->format('d/m/Y')]) }} · @endif{{ __('déposé le :date', ['date' => $d->created_at->format('d/m/Y')]) }} · {{ $size($d->file_size) }}@if ($d->archived_at) · {{ __('archivé le :date', ['date' => $d->archived_at->format('d/m/Y')]) }}@endif</span></span>
              <span class="flex flex-wrap gap-2">
                <a href="{{ route('official-docs.download', $d->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-1.5 text-pine">{{ __('Télécharger') }}</a>
                @if ($canEdit && $d->status === 'current')<a href="{{ route('official-docs.index', ['remplacer' => $d->id]) }}#depot" class="rounded-md border border-ink/15 bg-white px-3 py-1.5">{{ __('Nouvelle version') }}</a>@endif
              </span>
            </li>
          @endforeach
        </ul>
      </section>
    @endforeach
  @endif

  @if ($canEdit && ! $archived)
    <form id="depot" method="POST" action="{{ route('official-docs.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-3 rounded-lg border border-ink/10 bg-white p-5 text-sm sm:grid-cols-2">@csrf
      @if ($replace)
        <input type="hidden" name="replaces_id" value="{{ $replace->id }}">
        <p class="font-semibold text-navy sm:col-span-2">{{ __('Nouvelle version de « :title »', ['title' => $replace->title]) }}</p>
        <p class="text-xs text-ink/55 sm:col-span-2">{{ __('La version actuelle sera archivée (elle reste téléchargeable).') }} <a href="{{ route('official-docs.index') }}" class="text-pine hover:underline">{{ __('Annuler') }}</a></p>
      @else
        <p class="font-semibold text-navy sm:col-span-2">{{ __('Déposer un document') }}</p>
        <label class="block">{{ __('Catégorie') }}<select name="category" class="{{ $f }}">@foreach (\App\Models\Tenant\OfficialDocument::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category') === $k)>{{ __($l) }}</option>@endforeach</select></label>
        <label class="block">{{ __('Titre') }}<input name="title" required maxlength="200" value="{{ old('title') }}" class="{{ $f }}" placeholder="{{ __('Ex. : Statuts de la mutuelle') }}"></label>
      @endif
      <label class="block">{{ __('Version (facultatif)') }}<input name="version_label" maxlength="40" value="{{ old('version_label') }}" class="{{ $f }}" placeholder="{{ __('Ex. : 2026') }}"></label>
      <label class="block">{{ __('En vigueur depuis le (facultatif)') }}<input type="date" name="effective_on" value="{{ old('effective_on') }}" class="{{ $f }}"></label>
      <label class="block sm:col-span-2">{{ __('Fichier PDF (10 Mo au plus)') }}<input type="file" name="file" required accept="application/pdf" class="mt-1 block w-full min-w-0 text-sm"></label>
      <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button></div>
    </form>
  @endif
</x-layouts.tenant>
