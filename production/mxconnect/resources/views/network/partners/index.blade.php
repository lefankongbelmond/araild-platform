{{-- Programme partenaire (lot PA1, 2026-12-30) : candidatures et partenaires. --}}
@php $canEdit = \App\Support\NetworkAccess::can(auth('network')->user(), 'network.partners.approve'); @endphp
<x-layouts.network title="{{ __('Partenaires') }}">
  <h1 class="text-2xl font-semibold tracking-tight">{{ __('Programme partenaire') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Candidatures reçues depuis la page publique :url et partenaires dotés d’un code de recommandation. Les conditions et la rémunération sont fixées dans un contrat signé hors plateforme.', ['url' => route('partners.program')]) }}</p>
  @include('organization._temp-password')

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Candidatures') }}</h2>
      <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filtrer par état') }}">
        @foreach (\App\Models\Partner\PartnerApplication::STATUSES as $k => $v)
          <a href="{{ route('network.partners.index', ['statut' => $k]) }}" class="rounded-full px-3 py-1 {{ $status === $k ? 'bg-navy text-white' : 'border border-ink/15 text-ink/70' }}" @if($status === $k) aria-current="page" @endif>{{ __($v) }} ({{ (int) ($counts[$k] ?? 0) }})</a>
        @endforeach
      </nav>
    </div>
    @forelse ($applications as $a)
      <article class="border-t border-ink/5 px-5 py-4 text-sm sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="min-w-0"><b>{{ $a->organisation }}</b> · {{ $a->contact_name }} <span class="ml-2 rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ $kinds[$a->kind] ?? $a->kind }}</span></div>
          <span class="text-xs text-ink/45">{{ $a->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <p class="mt-1 break-all text-ink/70"><a class="text-pine hover:underline" href="mailto:{{ $a->email }}">{{ $a->email }}</a>@if($a->phone) · {{ $a->phone }}@endif @if($a->city || $a->country) · {{ collect([$a->city, $a->country])->filter()->implode(', ') }}@endif</p>
        @if ($a->message)<p class="mt-2 whitespace-pre-line text-ink/80">{{ $a->message }}</p>@endif
        @if ($a->status !== 'new')
          <p class="mt-2 text-xs text-ink/55">{{ __('Décision du :date par :name', ['date' => $a->decided_at?->format('d/m/Y H:i') ?? '—', 'name' => $a->decided_by_name ?: '—']) }}@if($a->decision_note) — {{ $a->decision_note }}@endif</p>
        @elseif ($canEdit)
          @php $parts = preg_split('/\s+/', trim($a->contact_name), 2); @endphp
          <details class="mt-3 rounded-xl border border-ink/10 p-3">
            <summary class="cursor-pointer font-semibold text-navy">{{ __('Accepter et ouvrir l’accès') }}</summary>
            <p class="mt-2 text-xs text-ink/60">{{ __('Crée l’organisation partenaire, son code de recommandation et le premier accès (administrateur). Le mot de passe provisoire s’affiche une seule fois.') }}</p>
            <form method="POST" action="{{ route('network.partners.approve', $a->id) }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf
              <label class="block text-sm font-medium">{{ __('Prénom') }}<input name="first_name" required maxlength="120" value="{{ $parts[0] ?? '' }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
              <label class="block text-sm font-medium">{{ __('Nom') }}<input name="last_name" required maxlength="120" value="{{ $parts[1] ?? '' }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
              <label class="block text-sm font-medium">{{ __('E-mail de connexion') }}<input type="email" name="email" required maxlength="180" value="{{ $a->email }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
              <label class="block text-sm font-medium">{{ __('Téléphone') }}<input name="phone" maxlength="40" value="{{ $a->phone }}" class="mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm"></label>
              <div class="sm:col-span-2"><button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Accepter la candidature') }}</button></div>
            </form>
          </details>
          <details class="mt-2 rounded-xl border border-ink/10 p-3">
            <summary class="cursor-pointer font-semibold text-clay">{{ __('Refuser') }}</summary>
            <form method="POST" action="{{ route('network.partners.reject', $a->id) }}" class="mt-3 grid gap-2">@csrf
              <label class="block text-sm font-medium">{{ __('Motif (conservé, non envoyé automatiquement)') }}<textarea name="note" required minlength="5" maxlength="1000" rows="2" class="mt-1 w-full rounded-xl border border-ink/10 bg-white px-3 py-2 text-sm"></textarea></label>
              <div><button class="h-10 rounded-xl border border-clay/40 px-4 text-sm font-semibold text-clay">{{ __('Refuser la candidature') }}</button></div>
            </form>
          </details>
        @endif
      </article>
    @empty
      <p class="border-t border-ink/5 px-5 py-8 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune candidature dans cet état.') }}</p>
    @endforelse
    @if ($applications->hasPages())<div class="border-t border-ink/5 px-5 py-3 sm:px-6">{{ $applications->links() }}</div>@endif
  </section>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Partenaires') }}</h2>
      <p class="mt-1 text-sm text-ink/60">{{ __('Organisations de type « Partenaire ». Visites : une par navigateur et par jour. Demandes : demandes de démonstration envoyées dans les 90 jours suivant une visite du lien.') }}</p>
    </div>
    @forelse ($partners as $p)
      <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6">
        <div class="min-w-0">
          <a href="{{ route('network.organizations.show', $p['org']->id) }}" class="font-semibold text-pine hover:underline">{{ $p['org']->name }}</a>
          @if ($p['profile'])
            <div class="text-xs text-ink/60"><span class="font-mono font-semibold text-navy">{{ $p['profile']->code }}</span> · {{ __(\App\Models\Partner\PartnerProfile::STATUSES[$p['profile']->status] ?? $p['profile']->status) }}
              · {{ __(':v visite(s) sur 30 jours, :t au total', ['v' => $p['stats']['visits_30'], 't' => $p['stats']['visits_all']]) }} · {{ __(':n demande(s) de démonstration', ['n' => $p['stats']['leads']]) }}</div>
          @else
            <div class="text-xs text-ink/55">{{ __('Aucun code de recommandation.') }}</div>
          @endif
        </div>
        @if ($canEdit)
          <div class="flex flex-wrap gap-2">
            @if (! $p['profile'])
              <form method="POST" action="{{ route('network.partners.enable', $p['org']->id) }}">@csrf<button class="h-9 rounded-xl bg-navy px-3 text-sm font-semibold text-white">{{ __('Activer le programme') }}</button></form>
            @else
              <form method="POST" action="{{ route('network.partners.status', $p['org']->id) }}">@csrf<input type="hidden" name="status" value="{{ $p['profile']->status === 'active' ? 'paused' : 'active' }}">
                <button class="h-9 rounded-xl border border-ink/15 px-3 text-sm {{ $p['profile']->status === 'active' ? 'text-clay' : 'text-navy' }}">{{ $p['profile']->status === 'active' ? __('Suspendre le code') : __('Réactiver le code') }}</button></form>
            @endif
          </div>
        @endif
      </div>
    @empty
      <p class="border-t border-ink/5 px-5 py-8 text-center text-sm text-ink/45 sm:px-6">{{ __('Aucune organisation partenaire pour le moment.') }}</p>
    @endforelse
  </section>
</x-layouts.network>
