{{-- Accès à transmettre (mot de passe provisoire affiché UNE seule fois). Utilisé par l'équipe de l'organisation et par le super-admin. --}}
@php $tp = session('temp_password'); @endphp
@if (is_array($tp))
  <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm" role="status">
    <b>{{ __('Accès à transmettre') }}</b> {{ __('(affiché une seule fois) :') }}
    <div class="mt-2 grid gap-1 sm:grid-cols-3"><span class="min-w-0 break-all">{{ __('Adresse :') }} <b class="select-all">{{ route('org.login') }}</b></span><span class="min-w-0 break-all">{{ __('Identifiant :') }} <b class="select-all">{{ $tp['email'] }}</b></span><span>{{ __('Mot de passe provisoire :') }} <b class="select-all font-mono">{{ $tp['password'] }}</b></span></div>
    <p class="mt-1 text-xs text-ink/60">{{ __('À la première connexion, la personne choisit son mot de passe puis active la double authentification.') }}</p>
  </div>
@endif
