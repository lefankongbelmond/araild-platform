{{-- Prospects du partenaire (lot PA2) : suivi commercial simple. Coordonnées seulement avec consentement. --}}
@php
  $field = 'mt-1 h-10 w-full rounded-lg border border-ink/15 bg-white px-3 text-sm';
  $p = $edit;
@endphp
<x-layouts.organization title="{{ __('Prospects') }}">
  <x-tenant.hero icon="users" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Prospects') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Les structures que vous accompagnez vers MX-CONNECT, étape par étape.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
    <a href="{{ route('org.partner.prospects') }}" class="rounded-full px-3 py-1 {{ ! $stage ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}">{{ __('Tous') }} ({{ (int) $counts->sum() }})</a>
    @foreach ($stages as $k => $v)
      <a href="{{ route('org.partner.prospects', ['etape' => $k]) }}" class="rounded-full px-3 py-1 {{ $stage === $k ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}">{{ $v }} ({{ (int) ($counts[$k] ?? 0) }})</a>
    @endforeach
    <a href="{{ route('org.partner.prospects', ['nouveau' => 1]) }}#fiche" class="ml-auto rounded-lg bg-pine px-3 py-2 text-sm font-semibold text-white">{{ __('Nouveau prospect') }}</a>
  </div>

  @if ($p || $creating)
    <x-tenant.panel class="mt-6 p-6">
      <h2 id="fiche" class="text-lg font-bold text-[#0B1F3A]">{{ $p ? $p->name : __('Nouveau prospect') }}</h2>
      <form method="POST" action="{{ $p ? route('org.partner.prospects.update', $p->id) : route('org.partner.prospects.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf
        <label class="block text-sm font-medium">{{ __('Structure') }}<input name="name" required maxlength="180" value="{{ old('name', $p?->name) }}" class="{{ $field }}"></label>
        <label class="block text-sm font-medium">{{ __('Type') }}<select name="kind" class="{{ $field }}">@foreach ($kinds as $k => $v)<option value="{{ $k }}" @selected(old('kind', $p?->kind) === $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Ville') }}<input name="city" maxlength="120" value="{{ old('city', $p?->city) }}" class="{{ $field }}"></label>
        <label class="block text-sm font-medium">{{ __('Pays') }}<input name="country" maxlength="120" value="{{ old('country', $p?->country) }}" class="{{ $field }}"></label>
        <fieldset class="rounded-lg border border-ink/10 p-3 sm:col-span-2"><legend class="px-1 text-sm font-medium">{{ __('Personne de contact') }}</legend>
          <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="consent" value="1" class="mt-1" @checked(old('consent', $p?->consent_at))> <span>{{ __('La personne a accepté que je garde ses coordonnées pour la suivre. Sans cette case, ses coordonnées ne sont pas enregistrées.') }}</span></label>
          <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="block text-sm font-medium sm:col-span-2">{{ __('Comment l’accord a été obtenu') }}<input name="consent_note" maxlength="255" value="{{ old('consent_note', $p?->consent_note) }}" placeholder="{{ __('Ex. échange téléphonique du 12/01') }}" class="{{ $field }}"></label>
            <label class="block text-sm font-medium">{{ __('Nom') }}<input name="contact_name" maxlength="160" value="{{ old('contact_name', $p?->contact_name) }}" class="{{ $field }}"></label>
            <label class="block text-sm font-medium">{{ __('Téléphone') }}<input name="contact_phone" maxlength="40" inputmode="tel" value="{{ old('contact_phone', $p?->contact_phone) }}" class="{{ $field }}"></label>
            <label class="block text-sm font-medium sm:col-span-2">{{ __('E-mail') }}<input type="email" name="contact_email" maxlength="180" value="{{ old('contact_email', $p?->contact_email) }}" class="{{ $field }}"></label>
          </div></fieldset>
        <label class="block text-sm font-medium">{{ __('Étape') }}<select name="stage" class="{{ $field }}">@foreach ($stages as $k => $v)<option value="{{ $k }}" @selected(old('stage', $p?->stage ?? 'new') === $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Prochaine action le') }}<input type="date" name="next_action_on" value="{{ old('next_action_on', $p?->next_action_on?->toDateString()) }}" class="{{ $field }}"></label>
        <label class="block text-sm font-medium sm:col-span-2">{{ __('Si perdu : pourquoi') }}<input name="lost_reason" maxlength="255" value="{{ old('lost_reason', $p?->lost_reason) }}" class="{{ $field }}"></label>
        <label class="block text-sm font-medium sm:col-span-2">{{ __('Notes') }}<textarea name="notes" rows="3" maxlength="3000" class="mt-1 w-full rounded-lg border border-ink/15 bg-white px-3 py-2 text-sm">{{ old('notes', $p?->notes) }}</textarea></label>
        <p class="text-xs text-ink/55 sm:col-span-2">{{ __('N’inscrivez aucune information de santé. Le passage d’un prospect en client (mutuelle rattachée à votre partenariat) est décidé par l’équipe MX-CONNECT.') }}</p>
        <div class="flex flex-wrap gap-2 sm:col-span-2"><button class="h-10 rounded-lg bg-pine px-4 text-sm font-semibold text-white">{{ __('Enregistrer') }}</button>
          <a href="{{ route('org.partner.prospects') }}" class="h-10 rounded-lg border border-ink/15 px-4 py-2 text-sm text-ink/70">{{ __('Annuler') }}</a></div>
      </form>
    </x-tenant.panel>
  @endif

  <x-tenant.panel class="mt-6">
    @if ($prospects->isEmpty())
      <p class="p-6 text-sm text-ink/55">{{ __('Aucun prospect pour le moment.') }}</p>
    @else
      <ul class="divide-y divide-ink/5">
        @foreach ($prospects as $x)
          <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
            <span class="min-w-0"><a href="{{ route('org.partner.prospects', ['modifier' => $x->id]) }}#fiche" class="font-semibold text-pine hover:underline">{{ $x->name }}</a>
              <span class="block text-xs text-ink/55">{{ $kinds[$x->kind] ?? $x->kind }}@if($x->city) · {{ $x->city }}@endif @if($x->contact_name) · {{ $x->contact_name }}@endif @if($x->next_action_on) · {{ __('prochaine action le :date', ['date' => $x->next_action_on->format('d/m/Y')]) }}@endif</span></span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $x->stage === 'won' ? 'bg-leaf-50 text-leaf-700' : ($x->stage === 'lost' ? 'bg-mist text-ink/50' : 'bg-mist text-pine') }}">{{ $stages[$x->stage] ?? $x->stage }}</span>
          </li>
        @endforeach
      </ul>
      @if ($prospects->hasPages())<div class="border-t border-ink/5 px-6 py-3">{{ $prospects->links() }}</div>@endif
    @endif
  </x-tenant.panel>
</x-layouts.organization>
