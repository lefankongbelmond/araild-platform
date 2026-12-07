{{-- Contrats collectifs des entreprises partenaires (lot E1, 2026-12-19). --}}
<x-layouts.tenant :title="__('Contrats collectifs')">
  @php
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $tones = ['active' => 'bg-leaf-50 text-leaf-700', 'suspended' => 'bg-amber-50 text-amber-700', 'ended' => 'bg-mist text-ink/60'];
  @endphp
  <x-tenant.hero icon="library" :kicker="__('Gestion des adhérents')" tone="brand">
    <x-slot:title>{{ __('Contrats collectifs') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Entreprises partenaires qui couvrent leurs salariés : formule, part patronale en pourcentage de la cotisation, salariés rattachés avec leur matricule.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <x-tenant.panel class="mt-6" :title="__('Contrats (:count)', ['count' => $contracts->count()])" icon="library">
    @if ($contracts->isEmpty())
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun contrat collectif pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($contracts as $c)
          <li class="py-3 text-sm">
            <a href="{{ route('collective.show', $c->id) }}" class="flex flex-wrap items-start justify-between gap-2 hover:text-pine">
              <span class="min-w-0"><b>{{ $c->employer_name }}</b>
                <span class="block text-xs text-ink/55">{{ $c->reference }} · {{ $c->guarantee?->name }} · {{ __('part patronale :p %', ['p' => rtrim(rtrim((string) $c->employer_share_percent, '0'), '.')]) }}</span></span>
              <span class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-ink/55">{{ trans_choice(':count salarié|:count salariés', $c->active_count, ['count' => $c->active_count]) }}</span>
                @if ($c->pending_requests ?? 0)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ trans_choice(':count demande en attente|:count demandes en attente', $c->pending_requests, ['count' => $c->pending_requests]) }}</span>@endif
                <span class="rounded-full px-2 py-0.5 {{ $tones[$c->status] ?? 'bg-mist' }}">{{ $c->statusLabel() }}</span>
              </span>
            </a>
          </li>
        @endforeach
      </ul>
    @endif
  </x-tenant.panel>

  @if ($canCreate)
    <x-tenant.panel class="mt-6" :title="__('Nouveau contrat collectif')" icon="plus">
      @if ($partners->isEmpty())
        <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucune entreprise partenaire pour l’instant. L’équipe MX-CONNECT propose le partenariat ; vous l’acceptez dans Paramètres → Affiliations, puis vous enregistrez ici son contrat.') }}
          @acces('affiliations.index')<a href="{{ route('affiliations.index') }}" class="text-pine hover:underline">{{ __('Voir les affiliations') }}</a>@endacces</p>
      @else
        <form method="POST" action="{{ route('collective.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Entreprise partenaire') }}<select name="organization_id" required class="{{ $f }}">@foreach ($partners as $p)<option value="{{ $p->id }}" @selected((int) old('organization_id') === $p->id)>{{ $p->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('Formule') }}<select name="guarantee_id" required class="{{ $f }}">@foreach ($guarantees as $g)<option value="{{ $g->id }}" @selected((int) old('guarantee_id') === $g->id)>{{ $g->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('Part patronale (% de la cotisation)') }}<input name="employer_share_percent" type="number" min="0" max="100" step="0.01" required value="{{ old('employer_share_percent') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Début du contrat') }}<input type="date" name="starts_on" required value="{{ old('starts_on', today()->toDateString()) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Contact RH') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="contact_name" maxlength="160" value="{{ old('contact_name') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('E-mail du contact') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input type="email" name="contact_email" maxlength="180" value="{{ old('contact_email') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Téléphone du contact') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="contact_phone" maxlength="40" value="{{ old('contact_phone') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Notes internes') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><textarea name="notes" maxlength="2000" rows="2" class="{{ $f }}">{{ old('notes') }}</textarea></label>
          <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Enregistrer le contrat') }}</button>
            <p class="mt-2 text-xs text-ink/50">{{ __('La cotisation de chaque salarié reste celle de sa souscription à la formule ; la part patronale en est un pourcentage. Les salariés doivent avoir une souscription validée à cette formule avant d’être rattachés.') }}</p></div>
        </form>
      @endif
    </x-tenant.panel>
  @endif
</x-layouts.tenant>
