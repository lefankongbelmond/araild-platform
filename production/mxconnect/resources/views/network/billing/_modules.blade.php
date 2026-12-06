{{-- Choix des modules d'un plan (lot S3, 2026-12-08). $list = null : tous les modules. --}}
@php $all = $list === null; @endphp
<fieldset class="sm:col-span-2 rounded-md border border-ink/10 p-3 text-sm">
  <legend class="px-1 text-sm font-medium">{{ __('Modules inclus') }}</legend>
  <label class="flex items-center gap-2"><input type="radio" name="scope" value="all" @checked($all)> {{ __('Tous les modules (aucune restriction)') }}</label>
  <label class="mt-1 flex items-center gap-2"><input type="radio" name="scope" value="selected" @checked(! $all)> {{ __('Seulement les modules cochés') }}</label>
  <div class="mt-2 grid gap-1 sm:grid-cols-2">
    <label class="flex items-start gap-2 text-ink/50"><input type="checkbox" checked disabled class="mt-1"> <span>{{ __('Socle') }} <span class="text-xs">{{ __('(toujours inclus)') }}</span></span></label>
    @foreach (\App\Support\ProductCatalog::optionalModules() as $code)
      <label class="flex items-start gap-2"><input type="checkbox" name="modules[]" value="{{ $code }}" class="mt-1" @checked($all || in_array($code, $list, true))> <span>{{ \App\Support\ProductCatalog::moduleLabel($code) }}</span></label>
    @endforeach
  </div>
</fieldset>
