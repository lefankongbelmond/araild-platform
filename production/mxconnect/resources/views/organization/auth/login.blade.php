@php $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2.5 text-sm focus:border-pine focus:outline-none'; @endphp
<x-layouts.organization title="{{ __('Connexion') }}" :bare="true">
  <div class="grid gap-6 lg:grid-cols-2 lg:items-center">
    <section>
      <p class="text-[11.5px] font-semibold uppercase tracking-[.14em] text-brand-600">{{ __('Espace organisation') }}</p>
      <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-[#0B1F3A]">{{ __('Fédérations et entreprises partenaires') }}</h1>
      <p class="mt-3 text-[15px] text-ink/60">{{ __('Un espace sécurisé pour les fédérations de mutuelles, les employeurs et les partenaires : votre équipe, les mutuelles affiliées et leurs indicateurs, les contrats collectifs de vos salariés, le programme partenaire.') }}</p>
      <ul class="mt-5 space-y-2.5 text-sm text-ink/70">
        <li class="flex items-start gap-2"><span class="text-leaf-600"><x-tenant.icon name="check" :size="18"/></span> {{ __('Accès ouvert par l’équipe MX-CONNECT, puis équipe gérée par votre administrateur') }}</li>
        <li class="flex items-start gap-2"><span class="text-leaf-600"><x-tenant.icon name="check" :size="18"/></span> {{ __('Rôles adaptés à votre organisation') }}</li>
        <li class="flex items-start gap-2"><span class="text-leaf-600"><x-tenant.icon name="check" :size="18"/></span> {{ __('Aucune donnée d’adhérent ni de santé dans cet espace, double authentification obligatoire') }}</li>
      </ul>
    </section>
    <section class="rounded-3xl bg-white p-6 shadow-soft ring-1 ring-ink/[.05] sm:p-8">
      <h2 class="text-xl font-bold text-[#0B1F3A]">{{ __('Connexion') }}</h2>
      <form method="POST" action="{{ route('org.login.store') }}" class="mt-5 space-y-4">@csrf
        <label class="block text-sm font-medium">{{ __('Adresse e-mail') }}<input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ $f }}"></label>
        @error('email')<p class="text-xs text-clay">{{ $message }}</p>@enderror
        <label class="block text-sm font-medium">{{ __('Mot de passe') }}<input name="password" type="password" required autocomplete="current-password" class="{{ $f }}"></label>
        <label class="flex items-center gap-2 text-sm text-ink/70"><input type="checkbox" name="remember"> {{ __('Rester connecté sur cet appareil') }}</label>
        <button class="w-full rounded-md bg-pine px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Se connecter') }}</button>
      </form>
      <div class="mt-4 text-sm"><a href="{{ route('org.forgot') }}" class="text-brand-700 hover:underline">{{ __('Mot de passe oublié ?') }}</a></div>
      <p class="mt-5 border-t border-ink/[.06] pt-4 text-xs text-ink/55">{{ __('Votre organisation n’a pas encore d’accès ? Contactez l’équipe MX-CONNECT : le premier accès est ouvert après vérification de l’organisation.') }}</p>
    </section>
  </div>
</x-layouts.organization>
