{{-- Messages et réclamation d'une facture, côté établissement (lot P1, 2026-12-10). --}}
@php
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  $canWrite = \App\Support\TenantAccess::can('portal.cases.store');
@endphp
<section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm print:hidden" id="messages">
  <h2 class="font-semibold">{{ __('Messages et réclamation') }}</h2>
  @if ($threads->isEmpty())
    <p class="mt-2 text-ink/55">{{ __('Aucun échange sur cette facture.') }}</p>
  @else
    <ul class="mt-2 divide-y divide-ink/5">
      @foreach ($threads as $t)
        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
          <a href="{{ route('portal.cases.show', $t->id) }}" class="min-w-0 text-pine hover:underline">{{ $t->label() }} · {{ __(\App\Models\Tenant\CaseThread::KINDS[$t->kind] ?? $t->kind) }}</a>
          <span class="text-xs {{ $t->provider_unread ? 'font-semibold text-pine' : 'text-ink/60' }}">{{ $t->statusLabel() }}@if ($t->provider_unread) · {{ __('nouveau') }}@endif</span>
        </li>
      @endforeach
    </ul>
  @endif

  @if ($canWrite)
    <form method="POST" action="{{ route('portal.cases.store', $inv->id) }}" class="mt-4 space-y-3 border-t border-ink/10 pt-4">@csrf
      <fieldset class="flex flex-wrap gap-4">
        <legend class="sr-only">{{ __('Type d’échange') }}</legend>
        <label class="flex items-center gap-2"><input type="radio" name="kind" value="message" @checked(old('kind', 'message') === 'message')> {{ __('Poser une question') }}</label>
        <label class="flex items-center gap-2 {{ $hasOpenDispute ? 'text-ink/40' : '' }}"><input type="radio" name="kind" value="dispute" @checked(old('kind') === 'dispute') @disabled($hasOpenDispute)> {{ __('Faire une réclamation') }}</label>
      </fieldset>
      @if ($hasOpenDispute)<p class="text-xs text-ink/55">{{ __('Une réclamation est déjà en cours sur cette facture : complétez-la depuis son fil.') }}</p>@endif
      <div class="grid gap-3 sm:grid-cols-2">
        <label class="block font-medium">{{ __('Motif (réclamation)') }}
          <select name="category" class="{{ $f }}"><option value="">—</option>@foreach (\App\Models\Tenant\CaseThread::CATEGORIES as $k => $label)<option value="{{ $k }}" @selected(old('category') === $k)>{{ __($label) }}</option>@endforeach</select></label>
        <label class="block font-medium">{{ __('Montant contesté (facultatif)') }}
          <input name="disputed" type="number" min="0" step="any" value="{{ old('disputed') }}" class="{{ $f }}" inputmode="decimal"></label>
      </div>
      <label class="block font-medium">{{ __('Votre message') }}
        <textarea name="body" rows="4" required maxlength="4000" class="{{ $f }}">{{ old('body') }}</textarea></label>
      <p class="text-xs text-ink/55">{{ __('N’écrivez aucune information médicale : indiquez seulement les références (facture, n° de prestation, date des soins).') }}</p>
      <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Envoyer à la mutuelle') }}</button>
    </form>
  @endif
</section>
