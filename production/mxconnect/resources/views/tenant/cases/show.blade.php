{{-- Un fil de dossier, côté mutuelle (lot P1, 2026-12-10). --}}
@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm'; @endphp
<x-layouts.tenant :title="$t->label()">
  <x-tenant.hero icon="message" :kicker="__('Messages des établissements')" tone="brand">
    <x-slot:title>{{ $t->label() }}</x-slot:title>
    <x-slot:subtitle>{{ $provider?->name ?? '—' }}@if ($inv) · {{ __('Facture :invoice', ['invoice' => $inv->label()]) }}@endif</x-slot:subtitle>
    <x-slot:actions>
      <a href="{{ route('cases.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Tous les messages') }}</a>
      @if ($inv && \App\Support\TenantAccess::can('invoices.show'))<a href="{{ route('invoices.show', $inv->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Ouvrir la facture') }}</a>@endif
    </x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  @include('tenant.cases._thread', ['side' => 'mutual'])

  @if ($t->isActive())
    <div class="mt-4 grid items-start gap-4 lg:grid-cols-2">
      @if ($canReply)
        <form method="POST" action="{{ route('cases.reply', $t->id) }}" class="space-y-2 rounded-lg border border-ink/10 bg-white p-4 text-sm">@csrf
          <label class="block font-medium">{{ __('Répondre à l’établissement') }}<textarea name="body" rows="4" required maxlength="4000" class="{{ $f }}">{{ old('body') }}</textarea></label>
          <button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Envoyer') }}</button>
        </form>
      @endif
      @if ($t->isDispute() && $canDecide)
        <form method="POST" action="{{ route('cases.decide', $t->id) }}" class="space-y-2 rounded-lg border border-ink/10 bg-white p-4 text-sm">@csrf
          <p class="font-medium">{{ __('Décision sur la réclamation') }}</p>
          <label class="block">{{ __('Motif ou commentaire (obligatoire pour un refus)') }}<textarea name="note" rows="3" maxlength="1000" class="{{ $f }}">{{ old('note') }}</textarea></label>
          <div class="flex flex-wrap gap-2">
            <button name="decision" value="accept" class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Accepter') }}</button>
            <button name="decision" value="reject" class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm text-clay">{{ __('Refuser') }}</button>
          </div>
          <p class="text-xs text-ink/55">{{ __('Une décision ne modifie pas la facture : si une ligne doit être revue ou payée, faites-le depuis la facture.') }}</p>
        </form>
      @elseif (! $t->isDispute() && $canReply)
        <form method="POST" action="{{ route('cases.close', $t->id) }}" class="rounded-lg border border-ink/10 bg-white p-4 text-sm">@csrf
          <p class="text-ink/60">{{ __('Question traitée ? Clore le fil.') }}</p>
          <button class="mt-2 rounded-md border border-ink/15 bg-white px-4 py-2 text-sm">{{ __('Clore le fil') }}</button>
        </form>
      @endif
    </div>
  @endif
</x-layouts.tenant>
