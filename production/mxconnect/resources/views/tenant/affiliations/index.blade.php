{{--
  Affiliations de la mutuelle à une fédération ou un réseau mutualiste (écosystème, lot S2 — 2026-12-07).
  La mutuelle accepte ou refuse les demandes faites par l'équipe du réseau MX-CONNECT.
--}}
<x-layouts.tenant :title="__('Affiliations')">
  @php
    $tones = ['requested' => 'bg-amber-50 text-amber-700', 'active' => 'bg-leaf-50 text-leaf-700'];
    $f = 'w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  @endphp
  <x-tenant.hero icon="library" :kicker="__('Paramètres')" tone="brand">
    <x-slot:title>{{ __('Affiliations') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Fédérations ou réseaux mutualistes auxquels la mutuelle est rattachée, et entreprises partenaires pour un contrat collectif.') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('settings.index') }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Tous les paramètres') }}</a></x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  <div class="mt-6 rounded-lg border border-ink/10 bg-white p-4 text-sm text-ink/70">
    {{ __('Une affiliation ne donne à la fédération AUCUN accès à vos adhérents ni à leurs soins. Tant qu’elle est en vigueur, la fédération consulte seulement des chiffres agrégés de votre mutuelle (adhérents, cotisations, prestations, sinistralité), calculés comme dans votre tableau de pilotage, et rien du tout tant que votre mutuelle compte moins de :n adhérents. Vous pouvez mettre fin à une affiliation à tout moment.', ['n' => \App\Services\Organization\FederationIndicatorsService::THRESHOLD]) }}
  </div>

  <div class="mt-3 rounded-lg border border-ink/10 bg-white p-4 text-sm text-ink/70">
    {{ __('Un partenariat avec une entreprise vous permet d’enregistrer son contrat collectif et ses salariés (Contrats collectifs). L’entreprise ne voit aucune donnée de vos adhérents dans cette version.') }}
  </div>

  @if ($links->isEmpty())
    <p class="mt-6 rounded-lg border border-ink/10 bg-white p-6 text-center text-sm text-ink/55">{{ __('Aucune demande d’affiliation pour le moment.') }}</p>
  @else
    <ul class="mt-6 space-y-4">
      @foreach ($links as $l)
        @php $o = $l->organization; @endphp
        <li class="rounded-lg border border-ink/10 bg-white p-5">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="font-semibold text-navy">{{ $o?->name ?? '—' }}@if ($o?->short_name) <span class="font-normal text-ink/50">({{ $o->short_name }})</span>@endif</div>
              <div class="text-xs text-ink/55">{{ $l->kindLabel() }}@if ($o?->level) · {{ __(\App\Models\Central\Organization::LEVELS[$o->level] ?? $o->level) }}@endif @if ($o?->country) · {{ $o->country->name }}@endif · {{ __('Demandée le :date', ['date' => $l->created_at->format('d/m/Y')]) }}</div>
              @if ($l->request_note)<p class="mt-2 text-sm text-ink/75">{{ __('Message :') }} {{ $l->request_note }}</p>@endif
              @if ($l->decided_at)<p class="mt-1 text-xs text-ink/55">{{ __('Décision du :date par :name', ['date' => $l->decided_at->format('d/m/Y'), 'name' => $l->decided_by_name]) }}@if ($l->decision_note) · {{ __('Motif :') }} {{ $l->decision_note }}@endif</p>@endif
              @if ($l->ended_at)<p class="mt-1 text-xs text-ink/55">{{ __('Terminée le :date', ['date' => $l->ended_at->format('d/m/Y')]) }}</p>@endif
            </div>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tones[$l->status] ?? 'bg-mist text-ink/60' }}">{{ $l->statusLabel() }}</span>
          </div>

          @if ($canDecide && $l->status === 'requested')
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
              <form method="POST" action="{{ route('affiliations.decide', $l->id) }}">@csrf
                <input type="hidden" name="decision" value="approve">
                <button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white">{{ $l->kind === 'employer_client' ? __('Accepter le partenariat') : __('Accepter l’affiliation') }}</button>
              </form>
              <form method="POST" action="{{ route('affiliations.decide', $l->id) }}" class="space-y-2">@csrf
                <input type="hidden" name="decision" value="reject">
                <label class="block text-sm font-medium">{{ __('Motif du refus') }}<input name="note" required minlength="5" maxlength="500" class="mt-1 {{ $f }}"></label>
                <button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm text-clay">{{ __('Refuser') }}</button>
              </form>
            </div>
          @elseif ($canDecide && $l->status === 'active')
            <form method="POST" action="{{ route('affiliations.end', $l->id) }}" class="mt-4 space-y-2">@csrf
              <label class="block text-sm font-medium">{{ $l->kind === 'employer_client' ? __('Motif de la fin du partenariat') : __('Motif de la fin de l’affiliation') }}<input name="note" required minlength="5" maxlength="500" class="mt-1 {{ $f }}"></label>
              <button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm text-clay">{{ $l->kind === 'employer_client' ? __('Mettre fin au partenariat') : __('Mettre fin à l’affiliation') }}</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</x-layouts.tenant>
