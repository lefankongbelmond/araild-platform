{{-- Fiche d'un partenaire (lot PA2) : contrat, mutuelles clientes, prospects (sans coordonnées). --}}
@php $field = 'mt-1 h-9 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm'; @endphp
<x-layouts.network title="{{ $org->name }}">
  <a href="{{ route('network.partners.index') }}" class="text-sm text-pine hover:underline">← {{ __('Partenaires') }}</a>
  <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $org->name }}</h1>
  <p class="mt-1 text-sm text-ink/60">
    @if ($profile)<span class="font-mono font-semibold text-navy">{{ $profile->code }}</span> · {{ __(\App\Models\Partner\PartnerProfile::STATUSES[$profile->status] ?? $profile->status) }}
      · {{ __(':v visite(s) sur 30 jours, :t au total', ['v' => $stats['visits_30'], 't' => $stats['visits_all']]) }} · {{ __(':n demande(s) de démonstration', ['n' => $stats['leads']]) }}
    @else{{ __('Aucun code de recommandation.') }}@endif
    · <a href="{{ route('network.organizations.show', $org->id) }}" class="text-pine hover:underline">{{ __('Fiche organisation et accès') }}</a></p>

  @unless ($ready)
    <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('Les tables du lot seront créées à la prochaine mise à jour.') }}</p>
  @else
  <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
    <h2 class="text-lg font-bold text-navy">{{ __('Contrat') }}</h2>
    @if (! $current)
      <p class="mt-1 text-sm text-ink/60">{{ __('Aucune version du contrat n’est en vigueur.') }} <a href="{{ route('network.partners.contract') }}" class="text-pine hover:underline">{{ __('Contrat partenaire') }}</a></p>
    @elseif ($acceptance)
      <p class="mt-1 text-sm text-leaf-700">{{ __('Version :v acceptée le :date par :name.', ['v' => $current->version, 'date' => $acceptance->accepted_at->format('d/m/Y H:i'), 'name' => $acceptance->accepted_by_name]) }}</p>
    @else
      <p class="mt-1 text-sm text-amber-800">{{ __('La version :v en vigueur n’a pas encore été acceptée par le partenaire.', ['v' => $current->version]) }}</p>
    @endif
  </section>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Mutuelles clientes') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Rattachement décidé par l’équipe, exclusif (un seul partenaire par mutuelle) et daté : il servira au calcul des commissions sur les factures payées.') }}</p>
    </div>
    @forelse ($links as $l)
      <div class="flex flex-wrap items-start justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6 {{ $l->status === 'active' ? '' : 'text-ink/50' }}">
        <div class="min-w-0"><b>{{ $l->mutual?->name ?? $l->mutual_id }}</b>
          <span class="ml-2 rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerMutualLink::STATUSES[$l->status] ?? $l->status) }}</span>
          <div class="text-xs text-ink/55">{{ __('depuis le :date', ['date' => $l->started_on->format('d/m/Y')]) }}@if($l->ended_on) · {{ __('jusqu’au :date', ['date' => $l->ended_on->format('d/m/Y')]) }}@endif · {{ __(\App\Models\Partner\PartnerMutualLink::SOURCES[$l->source] ?? $l->source) }}@if($l->created_by_name) · {{ $l->created_by_name }}@endif</div>
          @if ($l->end_note)<div class="text-xs text-ink/55">{{ $l->end_note }}</div>@endif</div>
        @if ($l->status === 'active' && $canAttach)
          <form method="POST" action="{{ route('network.partners.clients.end', $l->id) }}" class="flex flex-wrap items-end gap-2">@csrf
            <input type="date" name="ended_on" required value="{{ now()->toDateString() }}" class="h-9 rounded-xl border border-ink/10 bg-white px-2 text-sm" aria-label="{{ __('Date de fin') }}">
            <input name="note" required minlength="5" maxlength="255" placeholder="{{ __('Motif de fin') }}" class="h-9 min-w-0 rounded-xl border border-ink/10 bg-white px-3 text-sm">
            <button class="h-9 rounded-xl border border-clay/40 px-3 text-sm text-clay">{{ __('Terminer') }}</button></form>
        @endif
      </div>
    @empty
      <p class="border-t border-ink/5 px-5 py-6 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune mutuelle cliente.') }}</p>
    @endforelse
    @if ($canAttach && $org->status === 'active')
      <form method="POST" action="{{ route('network.partners.clients.store', $org->id) }}" class="grid gap-3 border-t border-ink/5 bg-mist/40 px-5 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">@csrf
        <label class="block text-xs font-medium text-ink/70">{{ __('Mutuelle') }}<select name="mutual_id" required class="{{ $field }}">@foreach ($mutuals as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Depuis le') }}<input type="date" name="started_on" required value="{{ now()->toDateString() }}" class="{{ $field }}"></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Origine') }}<select name="source" class="{{ $field }}">@foreach (\App\Models\Partner\PartnerMutualLink::SOURCES as $k => $v)<option value="{{ $k }}">{{ __($v) }}</option>@endforeach</select></label>
        <label class="block text-xs font-medium text-ink/70">{{ __('Prospect (facultatif)') }}<select name="partner_prospect_id" class="{{ $field }}"><option value="">—</option>@foreach ($prospects->where('stage', '!=', 'lost') as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
        <div class="sm:col-span-2 lg:col-span-4"><button class="h-9 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Rattacher au partenaire') }}</button></div>
      </form>
    @endif
  </section>

  @if (\App\Services\Partner\PartnerCommissionService::ready())
    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Commissions') }}</h2>
      <div class="mt-2 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('network.partners.commissions', ['partenaire' => $org->id, 'statut' => 'pending']) }}" class="rounded-xl border border-ink/15 px-3 py-2 text-navy">{{ __('Voir les commissions') }}</a>
        <a href="{{ route('network.partners.statement', ['organization' => $org->id, 'mois' => now()->format('Y-m')]) }}" class="rounded-xl border border-ink/15 px-3 py-2 text-navy">{{ __('Relevé du mois (Excel)') }}</a>
        <a href="{{ route('network.partners.statement', ['organization' => $org->id, 'mois' => now()->subMonthNoOverflow()->format('Y-m')]) }}" class="rounded-xl border border-ink/15 px-3 py-2 text-navy">{{ __('Relevé du mois précédent (Excel)') }}</a>
      </div>
    </section>
  @endif

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Prospects du partenaire') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Structures prospectées et étape. Les coordonnées des personnes restent dans l’espace du partenaire.') }}</p>
    </div>
    @forelse ($prospects as $p)
      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ink/5 px-5 py-2.5 text-sm sm:px-6">
        <span class="min-w-0"><b>{{ $p->name }}</b> · {{ __(\App\Models\Partner\PartnerProspect::KINDS[$p->kind] ?? $p->kind) }}@if($p->city) · {{ $p->city }}@endif</span>
        <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerProspect::STAGES[$p->stage] ?? $p->stage) }}</span>
      </div>
    @empty
      <p class="border-t border-ink/5 px-5 py-6 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucun prospect.') }}</p>
    @endforelse
  </section>
  @endunless
</x-layouts.network>
