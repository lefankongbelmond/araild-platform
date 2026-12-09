@php $T = \App\Models\Tenant\ProviderConvention::TYPES; $S = ['captured' => __('À valider'), 'validated' => __('Validées'), 'rejected' => __('Rejetées'), 'controlled' => __('Contrôlées')]; @endphp
<x-layouts.tenant :title="$provider?->name ?? 'Prestataire'">
  <a href="{{ route('providers.index') }}" class="text-sm text-pine hover:underline">{{ __('← Prestataires conventionnés') }}</a>
  <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">{{ $provider?->name ?? 'Prestataire n° ' . $c->care_provider_id }}</h1>
      <p class="mt-1 text-sm text-ink/55">{{ __($T[$provider?->type] ?? '') }}@if($provider?->locality) · {{ $provider->locality }}@endif @if($provider?->phone) · {{ $provider->phone }}@endif</p>
    </div>
    <div class="flex flex-wrap gap-2">
      @if ($c->inForce())<span class="rounded-full bg-mist px-3 py-1 text-sm text-pine">{{ __('Convention en vigueur') }}</span>
      @elseif (! $c->active)<span class="rounded-full bg-clay/10 px-3 py-1 text-sm text-clay">{{ __('Convention suspendue') }}</span>
      @else<span class="rounded-full bg-amber-50 px-3 py-1 text-sm text-amber-700">{{ __('Hors des dates de la convention') }}</span>@endif
    </div>
  </div>

  <div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="rounded-lg border border-ink/10 bg-white p-5 text-sm lg:col-span-2">
      <h2 class="font-semibold">{{ __('Convention') }}</h2>
      <dl class="mt-3 grid gap-3 sm:grid-cols-2">
        <div><dt class="text-ink/50">{{ __('Numéro') }}</dt><dd>{{ $c->reference ?: '—' }}</dd></div>
        <div><dt class="text-ink/50">{{ __('Période') }}</dt><dd>{{ $c->starts_on?->format('d/m/Y') ?? '…' }} → {{ $c->ends_on?->format('d/m/Y') ?? '…' }}</dd></div>
        <div><dt class="text-ink/50">{{ __('Contact') }}</dt><dd>{{ $c->contact_name ?: '—' }}@if($c->contact_phone) · {{ $c->contact_phone }}@endif</dd></div>
        <div><dt class="text-ink/50">{{ __('Vérifications de droits (30 jours)') }}</dt><dd>{{ $checks }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-ink/50">{{ __('Garanties qui l’acceptent (réseau de soins)') }}</dt><dd>{{ $guarantees->isNotEmpty() ? $guarantees->implode(', ') : __('Aucune : cet établissement est hors du réseau de toutes les garanties en cours.') }}</dd></div>
        @if ($c->signed_on)<div><dt class="text-ink/50">{{ __('Signée le') }}</dt><dd>{{ $c->signed_on->format('d/m/Y') }}</dd></div>@endif
        @if ($c->transmission_days || $c->payment_days)<div><dt class="text-ink/50">{{ __('Délais') }}</dt><dd>@if($c->transmission_days){{ __('Transmission : :count j', ['count' => $c->transmission_days]) }} @endif @if($c->payment_days)· {{ __('Paiement : :count j', ['count' => $c->payment_days]) }} @endif</dd></div>@endif
        @if ($c->billing_terms)<div class="sm:col-span-2"><dt class="text-ink/50">{{ __('Conditions de facturation') }}</dt><dd class="whitespace-pre-line">{{ $c->billing_terms }}</dd></div>@endif
        @if ($c->notes)<div class="sm:col-span-2"><dt class="text-ink/50">{{ __('Notes internes') }}</dt><dd class="whitespace-pre-line">{{ $c->notes }}</dd></div>@endif
      </dl>
      @if ($canEdit)
        <div class="mt-4 flex flex-wrap gap-3">
          <a href="{{ route('providers.edit', $c->id) }}" class="rounded-md border border-ink/15 px-4 py-2 text-sm font-medium hover:bg-mist">{{ __('Modifier') }}</a>
          <form method="POST" action="{{ route('providers.toggle', $c->id) }}" onsubmit="return window.confirm({{ Js::from($c->active ? __('Suspendre la convention ? Les comptes du prestataire ne pourront plus vérifier de droits ni déclarer de soins.') : __('Réactiver la convention ?')) }})">@csrf
            <button class="rounded-md px-4 py-2 text-sm font-medium {{ $c->active ? 'text-clay hover:bg-clay/10' : 'text-pine hover:bg-mist' }}">{{ $c->active ? __('Suspendre la convention') : __('Réactiver la convention') }}</button></form>
        </div>
      @endif
    </section>

    <section class="space-y-4 text-sm">
      <div class="rounded-lg border border-ink/10 bg-white p-5">
        <h2 class="font-semibold">{{ __('Prises en charge') }}</h2>
        <ul class="mt-2 space-y-1">@foreach ($S as $k => $v)<li class="flex justify-between"><span class="text-ink/60">{{ __($v) }}</span><b>{{ $stats[$k] ?? 0 }}</b></li>@endforeach</ul>
        <h2 class="mt-4 font-semibold">{{ __('Factures') }}</h2>
        <ul class="mt-2 space-y-1">
          <li class="flex justify-between"><span class="text-ink/60">{{ __('En attente de paiement') }}</span><b>{{ ($invoices['captured'] ?? 0) + ($invoices['processed'] ?? 0) + ($invoices['prepared'] ?? 0) }}</b></li>
          <li class="flex justify-between"><span class="text-ink/60">{{ __('Payées') }}</span><b>{{ $invoices['paid'] ?? 0 }}</b></li>
        </ul>
      </div>
    </section>
  </div>

  @if (session('temp_password'))@include('tenant.providers._temp-password')@endif
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <h2 class="font-semibold">{{ __('Espace prestataire MX-CONNECT') }}</h2>
    <p class="mt-1 text-ink/60">{{ __('Le personnel de l’établissement se connecte sur') }} <b>{{ rtrim((string) config('app.url'), '/') }}/espace-prestataire</b>{{ __(', avec ses rôles dans l’établissement (médecin, accueil, facturation…), puis ouvre votre portail. Chaque personne reçoit ici un compte « Prestataire de soins » à son nom dès sa première entrée : vous pouvez le désactiver dans « Équipe et rôles ».') }}</p>
    @if ($spaceMembers->isNotEmpty())
      <ul class="mt-3 divide-y divide-ink/5">
        @foreach ($spaceMembers as $sm)
          <li class="flex flex-wrap items-center justify-between gap-2 py-2 {{ $sm->active ? '' : 'text-ink/45' }}"><span><b>{{ $sm->account?->name }}</b> <span class="text-xs text-ink/50">{{ $sm->roleLabel() }}@if($sm->job_title) · {{ $sm->job_title }}@endif</span></span>
            <span class="text-xs">{{ $sm->active && $sm->account?->active ? __('Actif') : __('Désactivé par l’établissement') }}</span></li>
        @endforeach
      </ul>
    @endif
    @if ($canEdit && ! $spaceMembers->contains(fn ($sm) => $sm->role === 'admin' && $sm->active))
      <details class="mt-4" @if($errors->has('email')) open @endif>
        <summary class="cursor-pointer font-medium text-pine">{{ __('Ouvrir l’espace prestataire pour le responsable de l’établissement') }}</summary>
        <form method="POST" action="{{ route('providers.access', $c->id) }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf
          <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name') }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm"></label>
          <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name') }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm"></label>
          <label class="block text-sm font-medium">{{ __('E-mail (identifiant)') }}<input type="email" name="email" required maxlength="180" value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm"></label>
          <label class="block text-sm font-medium">{{ __('Téléphone') }}<input name="phone" maxlength="30" value="{{ old('phone') }}" class="mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm"></label>
          <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-navy">{{ __('Créer l’accès administrateur de l’établissement') }}</button>
            <p class="mt-1 text-xs text-ink/50">{{ __('Un mot de passe provisoire est affiché une seule fois ; ensuite l’établissement ajoute lui-même son personnel.') }}</p></div>
        </form>
      </details>
    @endif
  </section>

  @if (! empty($c->history))
    <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
      <h2 class="font-semibold">{{ __('Historique de la convention') }}</h2>
      <ul class="mt-2 space-y-1">
        @foreach (array_reverse($c->history) as $h)
          <li class="text-ink/70">{{ \Illuminate\Support\Carbon::parse($h['at'])->format('d/m/Y H:i') }} — {{ $h['event'] }}@if(! empty($h['by'])) · {{ $h['by'] }}@endif @if(! empty($h['fields']))<span class="text-xs text-ink/50">({{ implode(', ', $h['fields']) }})</span>@endif</li>
        @endforeach
      </ul>
    </section>
  @endif

  <section class="mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-semibold">{{ __('Comptes du portail prestataire') }}</h2>
      @acces('team.create')<a href="{{ route('team.create') }}" class="text-pine hover:underline">{{ __('Créer un compte (rôle « Prestataire de soins »)') }}</a>@endacces
    </div>
    <ul class="mt-3 divide-y divide-ink/5">
      @forelse ($accounts as $u)
        <li class="flex flex-wrap items-center justify-between gap-2 py-2 {{ $u->active ? '' : 'text-ink/45' }}"><span><b>{{ $u->name }}</b> <span class="text-xs text-ink/50">{{ $u->provider_account_id ? __('via l’espace prestataire') : $u->email }}</span></span>
          <span class="text-xs">{{ $u->active ? ($u->two_factor_confirmed_at ? __('Actif · double authentification active') : __('Actif · double authentification à configurer')) : __('Désactivé') }}</span></li>
      @empty
        <li class="py-2 text-ink/50">{{ __('Aucun compte. Créez-en un dans « Équipe et rôles » en choisissant le rôle « Prestataire de soins » et cet établissement.') }}</li>
      @endforelse
    </ul>
  </section>
</x-layouts.tenant>
