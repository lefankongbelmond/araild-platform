{{-- Espace partenaire (lot PA1, 2026-12-30) : code, lien, QR, suivi. Aucune identité de demandeur. --}}
@php $fmt = fn ($n) => number_format((int) $n, 0, ',', ' '); @endphp
<x-layouts.organization title="{{ __('Programme partenaire') }}">
  <x-tenant.hero icon="globe" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Programme partenaire') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Votre code, votre lien de recommandation et ce qu’il a apporté.') }}</x-slot:subtitle>
  </x-tenant.hero>

  @if ($contract && ! $acceptance)
    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">{{ __('Le contrat de partenariat (version :v) est à accepter.', ['v' => $contract->version]) }} <a href="{{ route('org.partner.contract') }}" class="font-semibold underline">{{ __('Lire le contrat') }}</a></div>
  @endif
  @if (! $profile)
    <x-tenant.panel class="mt-6 p-6 text-sm text-ink/70">{{ __('Votre code de recommandation n’est pas encore activé. L’équipe MX-CONNECT l’active après la signature de votre contrat de partenariat.') }}</x-tenant.panel>
  @else
    @if ($profile->status !== 'active')
      <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">{{ __('Votre code est suspendu : le lien reste accessible mais ne compte plus de visites ni de demandes. Contactez l’équipe MX-CONNECT.') }}</div>
    @endif
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
      <x-tenant.panel class="p-6">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Votre lien de recommandation') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Partagez ce lien ou ce QR code. Une demande de démonstration envoyée dans les 90 jours suivant la visite est attribuée à votre code (premier lien visité).') }}</p>
        <dl class="mt-4 space-y-3 text-sm">
          <div><dt class="text-xs text-ink/55">{{ __('Code partenaire') }}</dt><dd class="font-mono text-xl font-bold text-navy" dir="ltr">{{ $profile->code }}</dd></div>
          <div><dt class="text-xs text-ink/55">{{ __('Lien') }}</dt><dd class="flex flex-wrap items-center gap-2"><b id="pa-link" class="min-w-0 break-all select-all" dir="ltr">{{ $profile->link() }}</b>
            <button type="button" data-copy="pa-link" class="rounded-md border border-ink/15 px-3 py-1 text-xs font-semibold text-ink/80 hover:bg-mist">{{ __('Copier') }}</button></dd></div>
        </dl>
      </x-tenant.panel>
      <x-tenant.panel class="flex flex-col items-center justify-center p-6 text-center">
        @if ($qr)
          <div class="rounded-xl bg-white p-3" role="img" aria-label="{{ __('QR code du lien de recommandation') }}">{!! $qr !!}</div>
          <p class="mt-2 text-xs text-ink/55">{{ __('Clic droit ou appui long pour enregistrer l’image.') }}</p>
        @else
          <p class="text-sm text-ink/55">{{ __('QR code indisponible : utilisez le lien.') }}</p>
        @endif
      </x-tenant.panel>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
      <x-tenant.kpi label="{{ __('Visites (30 jours)') }}" :value="$fmt($stats['visits_30'])" icon="globe" tone="leaf"/>
      <x-tenant.kpi label="{{ __('Visites au total') }}" :value="$fmt($stats['visits_all'])" icon="chart" tone="brand"/>
      <x-tenant.kpi label="{{ __('Demandes (30 jours)') }}" :value="$fmt($stats['leads_30'])" icon="inbox" tone="violet"/>
      <x-tenant.kpi label="{{ __('Demandes au total') }}" :value="$fmt($stats['leads'])" icon="check" tone="amber"/>
    </div>

    <x-tenant.panel class="mt-6">
      <div class="px-6 pt-6 pb-4">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Demandes de démonstration attribuées') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Pour protéger les personnes, ni leur nom ni leurs coordonnées ne sont affichés : seulement la date, la taille annoncée et l’état de traitement par l’équipe MX-CONNECT.') }}</p>
      </div>
      @if ($leads->isEmpty())
        <p class="px-6 pb-6 text-sm text-ink/55">{{ __('Aucune demande attribuée pour le moment.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 border-t border-ink/5">
          @foreach ($leads as $l)
            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
              <span>{{ \Illuminate\Support\Carbon::parse($l->created_at)->format('d/m/Y') }}@if($l->members_range) · {{ __(':range adhérents', ['range' => __($ranges[$l->members_range] ?? $l->members_range)]) }}@endif</span>
              <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ $leadStatuses[$l->status] ?? $l->status }}</span>
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>
  @endif
  @if ($profile)
    <x-tenant.panel class="mt-6">
      <div class="px-6 pt-6 pb-4">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Mutuelles clientes') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Mutuelles rattachées à votre partenariat par l’équipe MX-CONNECT (un seul partenaire par mutuelle), avec leurs dates.') }}</p>
      </div>
      @if ($clients->isEmpty())
        <p class="px-6 pb-6 text-sm text-ink/55">{{ __('Aucune mutuelle cliente pour le moment.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 border-t border-ink/5">
          @foreach ($clients as $cl)
            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
              <span class="min-w-0"><b>{{ $cl->mutual?->name }}</b> · {{ __('depuis le :date', ['date' => $cl->started_on->format('d/m/Y')]) }}@if($cl->ended_on) · {{ __('jusqu’au :date', ['date' => $cl->ended_on->format('d/m/Y')]) }}@endif</span>
              <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerMutualLink::STATUSES[$cl->status] ?? $cl->status) }}</span>
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>
  @endif
  @if ($profile && ($canPhone || $payouts->isNotEmpty() || $profile->payout_phone))
    <x-tenant.panel class="mt-6">
      <div class="px-6 pt-6 pb-4">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ __('Versements Mobile Money') }}</h2>
        <p class="mt-1 text-sm text-ink/60">{{ __('Les sommes prévues par votre contrat peuvent vous être versées par Mobile Money (CamPay), sur le numéro indiqué ici par le responsable du partenariat.') }}</p>
        <p class="mt-2 text-sm">{{ __('Numéro de versement :') }} <b dir="ltr">{{ $profile->payout_phone ?: __('non renseigné') }}</b></p>
        @if ($canPhone)
          <form method="POST" action="{{ route('org.partner.phone') }}" class="mt-3 flex flex-wrap items-end gap-2">@csrf
            <label class="block min-w-0 text-sm font-medium">{{ __('Numéro MTN ou Orange Money') }}<input name="payout_phone" required maxlength="30" inputmode="tel" placeholder="6 70 00 00 00" class="mt-1 h-10 w-full rounded-lg border border-ink/15 bg-white px-3 text-sm"></label>
            <button class="h-10 rounded-lg bg-pine px-4 text-sm font-semibold text-white">{{ __('Enregistrer') }}</button>
          </form>
          @error('payout_phone')<p class="mt-1 text-xs text-clay">{{ $message }}</p>@enderror
        @endif
      </div>
      @if ($payouts->isNotEmpty())
        <ul class="divide-y divide-ink/5 border-t border-ink/5">
          @foreach ($payouts as $po)
            <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
              <span class="min-w-0">{{ $po->created_at->format('d/m/Y') }} · <b>{{ \App\Support\Locales::number($po->amount_minor) }} XAF</b> · {{ $po->note }}</span>
              <span class="rounded-full bg-mist px-2 py-0.5 text-xs text-pine">{{ __(\App\Models\Partner\PartnerPayout::STATUSES[$po->status] ?? $po->status) }}</span>
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>
  @endif
  <script>
    document.querySelectorAll('[data-copy]').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = document.getElementById(b.getAttribute('data-copy')).textContent.trim(), old = b.textContent;
        var done = function () { b.textContent = {{ \Illuminate\Support\Js::from(__('Copié')) }}; setTimeout(function () { b.textContent = old; }, 1800); };
        if (navigator.clipboard) { navigator.clipboard.writeText(t).then(done, function () {}); }
      });
    });
  </script>
</x-layouts.organization>
