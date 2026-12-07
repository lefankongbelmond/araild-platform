{{-- Cadre « Rapport mensuel par e-mail » (lot A3, 2026-12-29), commun au pilotage des mutuelles et à l'espace organisation.
     Paramètres : $sub (abonnement ou null), $email, $toggle (route), $test (route), $what (phrase de contenu). --}}
@php $configured = \App\Support\MailStatus::configured(); $on = $sub?->active; $statuses = array_map('__', \App\Models\Central\ReportSubscription::STATUSES); @endphp
<section class="print:hidden mt-6 rounded-lg border border-ink/10 bg-white p-5 text-sm">
  <h2 class="font-semibold">{{ __('Rapport mensuel par e-mail') }}</h2>
  <p class="mt-1 text-ink/60">{{ $what }} {{ __('Il est envoyé à votre adresse :email, au début de chaque mois. Uniquement des totaux, jamais de donnée de santé ni de nom.', ['email' => $email]) }}</p>
  @unless ($configured)
    <p class="mt-2 rounded-md bg-amber-50 px-3 py-2 text-amber-800">{{ __('L’envoi d’e-mails n’est pas encore configuré sur la plateforme : aucun rapport ne partira tant qu’il ne l’est pas. Votre choix est gardé.') }}</p>
  @endunless
  <p class="mt-2">{{ $on ? __('État : vous êtes abonné.') : __('État : vous n’êtes pas abonné.') }}
    @if ($sub?->last_status) <span class="text-ink/60">· {{ __('Dernier envoi automatique : :status', ['status' => $statuses[$sub->last_status] ?? $sub->last_status]) }}@if ($sub->last_sent_at) ({{ $sub->last_sent_at->format('d/m/Y') }})@endif</span>@endif</p>
  <div class="mt-3 flex flex-wrap gap-2">
    <form method="POST" action="{{ $toggle }}">@csrf<input type="hidden" name="active" value="{{ $on ? 0 : 1 }}">
      <button class="rounded-md {{ $on ? 'border border-ink/15 bg-white text-ink/80' : 'bg-pine text-white' }} px-4 py-2 text-sm font-medium">{{ $on ? __('Ne plus recevoir') : __('Recevoir chaque mois') }}</button></form>
    @if ($configured)
      <form method="POST" action="{{ $test }}">@csrf<button class="rounded-md border border-ink/15 bg-white px-4 py-2 text-sm font-medium text-ink/80">{{ __('M’envoyer le rapport du mois dernier maintenant') }}</button></form>
    @endif
  </div>
</section>
