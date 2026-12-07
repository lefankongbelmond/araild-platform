@php
  use App\Models\Central\Organization;
  use App\Models\Central\OrganizationMutualLink;
  $tones = ['requested' => 'bg-amber-50 text-amber-700', 'active' => 'bg-leaf-50 text-leaf-700', 'rejected' => 'bg-mist text-ink/60', 'ended' => 'bg-mist text-ink/60'];
  $events = ['created' => __('Création'), 'updated' => __('Modification'), 'suspended' => __('Suspension'), 'reactivated' => __('Réactivation'),
      'requested' => __('Demande'), 'approved' => __('Acceptée par la mutuelle'), 'rejected' => __('Refusée par la mutuelle'), 'ended' => __('Fin'),
      'access_added' => __('Accès à l’espace organisation ouvert'), 'access_reset' => __('Accès réinitialisé')];
@endphp
<x-layouts.network :title="$org->name">
  <div>
    <a href="{{ route('network.organizations.index') }}" class="text-sm text-pine hover:underline">← {{ __('Organisations') }}</a>
    <p class="mt-3 text-xs font-semibold uppercase tracking-[.14em] text-leaf-600">{{ $org->typeLabel() }}</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy sm:text-3xl">{{ $org->name }}@if ($org->short_name) <span class="text-lg font-semibold text-ink/50">({{ $org->short_name }})</span>@endif</h1>
    <p class="mt-1 text-sm text-ink/60">
      @if ($org->status === 'suspended')<span class="rounded-full bg-mist px-2 py-0.5 text-xs text-ink/60">{{ __('Suspendue') }}</span>@else<span class="rounded-full bg-leaf-50 px-2 py-0.5 text-xs text-leaf-700">{{ __('Active') }}</span>@endif
      @if ($org->level) · {{ __(Organization::LEVELS[$org->level] ?? $org->level) }}@endif
      @if ($org->country) · {{ $org->country->name }}@endif
      @if ($org->region) · {{ $org->region }}@endif
      @if ($org->city) · {{ $org->city }}@endif
    </p>
  </div>

  @if (in_array($org->type, ['federation', 'employer'], true))
    <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
      <div class="px-5 py-4 sm:px-6">
        @if ($org->isFederation())
          <h2 class="text-lg font-bold text-navy">{{ __('Mutuelles affiliées') }}</h2>
          <p class="mt-1 text-xs text-ink/55">{{ __('Une demande devient une affiliation seulement quand l’administrateur de la mutuelle l’accepte, dans son espace (Paramètres → Affiliations). La fédération ne verra que des chiffres agrégés, jamais de données nominatives ni médicales.') }}</p>
        @else
          <h2 class="text-lg font-bold text-navy">{{ __('Mutuelles partenaires') }}</h2>
          <p class="mt-1 text-xs text-ink/55">{{ __('Proposez à une mutuelle d’accueillir le contrat collectif de cette entreprise. Une fois la proposition acceptée par son administrateur (Paramètres → Affiliations), la mutuelle enregistre le contrat et les salariés dans son back-office.') }}</p>
        @endif
      </div>
      @if ($links->isEmpty())
        <p class="px-5 py-4 text-sm text-ink/55 sm:px-6">{{ __('Aucune mutuelle rattachée pour le moment.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 border-t border-ink/5">
          @foreach ($links as $l)
            <li class="px-5 py-4 sm:px-6">
              <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="font-semibold text-navy">{{ $l->mutual?->name ?? $l->mutual_id }}</div>
                  <div class="text-xs text-ink/55">{{ __('Demandée le :date', ['date' => $l->created_at->format('d/m/Y')]) }}@if ($l->decided_at) · {{ __('Décision du :date par :name', ['date' => $l->decided_at->format('d/m/Y'), 'name' => $l->decided_by_name]) }}@endif @if ($l->ended_at) · {{ __('Terminée le :date', ['date' => $l->ended_at->format('d/m/Y')]) }}@endif</div>
                  @if ($l->decision_note)<div class="mt-1 text-xs text-ink/70">{{ __('Motif :') }} {{ $l->decision_note }}</div>@endif
                </div>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $tones[$l->status] ?? 'bg-mist text-ink/60' }}">{{ $l->statusLabel() }}</span>
              </div>
              @if ($canEdit && in_array($l->status, ['requested', 'active'], true))
                <form method="POST" action="{{ route('network.organizations.links.end', $l->id) }}" class="mt-3 flex flex-wrap items-center gap-2">@csrf
                  <label class="sr-only" for="end{{ $l->id }}">{{ __('Motif') }}</label>
                  <input id="end{{ $l->id }}" name="note" required minlength="5" maxlength="500" placeholder="{{ $l->status === 'requested' ? __('Motif du retrait de la demande') : __('Motif de la fin de l’affiliation') }}" class="h-9 min-w-0 flex-1 rounded-xl border border-ink/10 bg-white px-3 text-sm max-w-sm">
                  <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm text-clay">{{ $l->status === 'requested' ? __('Retirer la demande') : __('Mettre fin') }}</button>
                </form>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
      @if ($canEdit && $org->status === 'active' && $mutuals->isEmpty())
        <p class="border-t border-ink/5 px-5 py-4 text-xs text-ink/55 sm:px-6">{{ $org->isFederation() ? __('Toutes les mutuelles agréées sont déjà rattachées à cette fédération ou ont une demande en cours.') : __('Toutes les mutuelles agréées sont déjà partenaires de cette entreprise ou ont une demande en cours.') }}</p>
      @elseif ($canEdit && $org->status === 'active')
        <form method="POST" action="{{ route('network.organizations.links.request', $org->id) }}" class="grid gap-3 border-t border-ink/5 px-5 py-4 sm:grid-cols-3 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Mutuelle agréée') }}
            <select name="mutual_id" required class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm">@foreach ($mutuals as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('Message à la mutuelle') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span>
            <input name="note" maxlength="1000" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
          <div class="flex items-end"><button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ $org->isFederation() ? __('Demander l’affiliation') : __('Proposer le partenariat') }}</button></div>
        </form>
      @endif
    </section>
  @else
    <section class="mt-6 rounded-2xl bg-white p-5 text-sm text-ink/70 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      @if ($org->type === 'employer')
        {{ __('Les contrats collectifs des employeurs seront gérés avec le produit MX-CONNECT ENTREPRISE, dans la mutuelle choisie par l’employeur.') }}
      @else
        {{ __('Le suivi des partenaires commerciaux (clients apportés, commissions sur factures payées) sera géré avec le produit MX-CONNECT PARTNERS.') }}
      @endif
    </section>
  @endif

  @if ($apiTokens->isNotEmpty())
    <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
      <div class="px-5 py-4 sm:px-6"><h2 class="text-lg font-bold text-navy">{{ __('Jetons d’API') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Créés par l’administrateur de l’organisation, en lecture seule. L’équipe peut en révoquer un en cas de doute.') }}</p></div>
      @foreach ($apiTokens as $t)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6">
          <span class="min-w-0"><b>{{ $t->name }}</b> · <code class="text-xs" dir="ltr">{{ $t->prefix }}…</code> · {{ $t->stateLabel() }}
            <span class="block text-xs text-ink/55">{{ implode(', ', (array) $t->scopes) }} · {{ __('expire le :date', ['date' => $t->expires_at->format('d/m/Y')]) }} · {{ __('dernier usage : :date', ['date' => $t->last_used_at?->format('d/m/Y H:i') ?? __('jamais')]) }}</span></span>
          @if (! $t->revoked_at && $canEdit)
            <form method="POST" action="{{ route('network.organizations.api.revoke', $t->id) }}">@csrf<button class="h-9 rounded-xl border border-clay/40 px-3 text-sm text-clay">{{ __('Révoquer') }}</button></form>
          @endif
        </div>
      @endforeach
    </section>
  @endif

  @if (! empty($accessRoles))
    <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
      <div class="px-5 py-4 sm:px-6">
        <h2 class="text-lg font-bold text-navy">{{ __('Accès à l’espace organisation') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Ouvrez le premier accès (administrateur de l’organisation) : il gère ensuite lui-même son équipe depuis :url.', ['url' => route('org.login')]) }}</p>
      </div>
      @include('organization._temp-password')
      @if ($access->isEmpty())
        <p class="px-5 py-3 text-sm text-ink/55 sm:px-6">{{ __('Aucun accès ouvert pour le moment.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 border-t border-ink/5">
          @foreach ($access as $ac)
            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm sm:px-6 {{ $ac->active ? '' : 'text-ink/45' }}">
              <div class="min-w-0"><b>{{ $ac->account?->name }}</b>
                <div class="break-all text-xs text-ink/55">{{ $ac->account?->email }} · {{ $ac->roleLabel() }}@unless($ac->active) · {{ __('Désactivé') }}@endunless
                  · {{ __('Dernière connexion : :date', ['date' => $ac->account?->last_login_at?->format('d/m/Y H:i') ?? __('jamais')]) }}</div></div>
              @if ($canEdit)
                <div class="flex flex-wrap gap-2">
                  <form method="POST" action="{{ route('network.organizations.access.toggle', $ac->id) }}">@csrf
                    <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm {{ $ac->active ? 'text-clay' : 'text-navy' }}">{{ $ac->active ? __('Désactiver') : __('Rétablir') }}</button></form>
                  <form method="POST" action="{{ route('network.organizations.access.reset', $ac->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Réinitialiser le mot de passe et la double authentification de cette personne ?')) }})">@csrf
                    <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm text-clay">{{ __('Réinitialiser l’accès') }}</button></form>
                </div>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
      @if ($canEdit && $org->status === 'active')
        <form method="POST" action="{{ route('network.organizations.access.store', $org->id) }}" class="grid gap-3 border-t border-ink/5 px-5 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-3">@csrf
          <label class="text-sm">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ old('first_name') }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
          <label class="text-sm">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ old('last_name') }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
          <label class="text-sm">{{ __('E-mail (identifiant)') }}<input type="email" name="email" required maxlength="180" value="{{ old('email') }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
          <label class="text-sm">{{ __('Téléphone') }}<input name="phone" maxlength="30" value="{{ old('phone') }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
          <label class="text-sm">{{ __('Rôle') }}<select name="role" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm">@foreach ($accessRoles as $k => $v)<option value="{{ $k }}" @selected(old('role', 'admin') === $k)>{{ __($v) }}</option>@endforeach</select></label>
          <div class="flex items-end"><button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Ouvrir l’accès') }}</button></div>
        </form>
      @endif
    </section>
  @endif

  <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
    <h2 class="text-lg font-bold text-navy">{{ __('Fiche') }}</h2>
    @if ($canEdit)
      <form method="POST" action="{{ route('network.organizations.update', $org->id) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
        @include('network.organizations._fields', ['org' => $org])
        <div class="flex items-end"><button class="h-10 rounded-xl bg-navy px-5 text-sm font-semibold text-white">{{ __('Enregistrer') }}</button></div>
      </form>
    @else
      <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
        @foreach ([__('N° d’enregistrement ou d’agrément') => $org->registration_number, __('Département') => $org->department, __('Personne de contact') => $org->contact_name, __('E-mail de contact') => $org->contact_email, __('Téléphone de contact') => $org->contact_phone, __('Description') => $org->description] as $label => $value)
          <div><dt class="text-xs text-ink/50">{{ $label }}</dt><dd class="text-ink/80">{{ $value ?: '—' }}</dd></div>
        @endforeach
      </dl>
    @endif
  </section>

  @if ($canEdit)
    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ $org->status === 'active' ? __('Suspendre l’organisation') : __('Réactiver l’organisation') }}</h2>
      <form method="POST" action="{{ route('network.organizations.status', $org->id) }}" class="mt-3 flex flex-wrap items-center gap-2">@csrf
        <input type="hidden" name="status" value="{{ $org->status === 'active' ? 'suspended' : 'active' }}">
        @if ($org->status === 'active')
          <label class="sr-only" for="snote">{{ __('Motif') }}</label>
          <input id="snote" name="note" required minlength="5" maxlength="500" placeholder="{{ __('Motif de la suspension') }}" class="h-10 min-w-0 flex-1 rounded-xl border border-ink/10 bg-white px-3 text-sm max-w-sm">
          <button class="h-10 rounded-xl border border-ink/15 px-4 text-sm text-clay">{{ __('Suspendre') }}</button>
        @else
          <button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Réactiver') }}</button>
        @endif
      </form>
      <p class="mt-2 text-xs text-ink/50">{{ __('Une organisation suspendue ne peut plus faire de nouvelle demande d’affiliation ; ses affiliations en vigueur et ses données sont conservées.') }}</p>
    </section>
  @endif

  @if (! empty($org->history))
    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Historique') }}</h2>
      <ul class="mt-3 space-y-1 text-xs text-ink/70">
        @foreach (array_reverse($org->history) as $h)
          <li>{{ \Illuminate\Support\Carbon::parse($h['at'])->format('d/m/Y H:i') }} · {{ $events[$h['event']] ?? $h['event'] }}@if (! empty($h['by'])) · {{ $h['by'] }}@endif @if (! empty($h['note'])) · {{ $h['note'] }}@endif</li>
        @endforeach
      </ul>
    </section>
  @endif
</x-layouts.network>
