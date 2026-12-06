@php
  use App\Support\ProductCatalog;
  // Produits et modules (lot S3, 2026-12-08) : chaque plan choisit ses modules (le socle est toujours inclus).
  $mods = ProductCatalog::MUTUAL_MODULES;
  $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
  $stateTone = ['available' => 'bg-leaf-50 text-leaf-700', 'partial' => 'bg-amber-50 text-amber-700', 'planned' => 'bg-mist text-ink/60'];
@endphp
<x-layouts.network :title="__('mxconnect.billing.plans')">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-semibold tracking-tight">{{ __('mxconnect.billing.plans') }}</h1>
      <p class="mt-1 text-sm text-ink/60">{{ __('mxconnect.billing.plans_sub') }}</p></div>
    <a href="{{ route('network.billing.index') }}" class="text-sm text-pine hover:underline">{{ __('mxconnect.billing.title') }} →</a>
  </div>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay">{{ $errors->first() }}</div>@endif

  <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 min-w-0 space-y-4">
      @forelse ($plans as $p)
        @php $list = $p->moduleList(); @endphp
        <section class="rounded-lg border border-ink/10 bg-white p-4 {{ $p->active ? '' : 'opacity-50' }}">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="font-semibold text-navy">{{ $p->name }}@if ($p->tier) <span class="text-sm font-normal text-ink/50">· {{ ProductCatalog::TIERS[$p->tier] ?? $p->tier }}</span>@endif</div>
              <div class="font-mono text-xs text-ink/40">{{ $p->code }}</div>
            </div>
            <div class="text-right text-sm">
              <div class="font-medium">{{ $p->currency ? $p->currency->format($p->price_minor) : $p->price_minor }} / {{ __('mxconnect.billing.int_'.$p->interval) }}</div>
              <div class="text-xs text-ink/55">{{ __('mxconnect.billing.max_members') }} : {{ $p->max_members ?? '∞' }} · {{ trans_choice(':count abonnement|:count abonnements', $p->subscriptions_count, ['count' => $p->subscriptions_count]) }}</div>
            </div>
          </div>
          <div class="mt-3 flex flex-wrap gap-2 text-xs">
            @if ($list === null)
              <span class="rounded-full bg-leaf-50 px-2 py-0.5 text-leaf-700">{{ __('Tous les modules') }}</span>
            @else
              @foreach ($mods as $code => [$label])
                @php $on = in_array($code, $list, true); @endphp<span class="rounded-full px-2 py-0.5 {{ $on ? 'bg-leaf-50 text-leaf-700' : 'bg-mist text-ink/40' }}">{{ $on ? '✓' : '✕' }} {{ __($label) }}</span>
              @endforeach
            @endif
          </div>
          <details class="mt-3">
            <summary class="cursor-pointer text-xs text-pine hover:underline">{{ __('Modifier') }}</summary>
            <form method="POST" action="{{ route('network.billing.plans.update', $p) }}" class="mt-3 grid gap-3 sm:grid-cols-2">@csrf
              <label class="block text-sm font-medium">{{ __('mxconnect.billing.name') }}<input name="name" required maxlength="120" value="{{ $p->name }}" class="{{ $f }}"></label>
              <label class="block text-sm font-medium">{{ __('Gamme') }}<select name="tier" class="{{ $f }}"><option value="">—</option>@foreach (ProductCatalog::TIERS as $k => $l)<option value="{{ $k }}" @selected($p->tier === $k)>{{ $l }}</option>@endforeach</select></label>
              <label class="block text-sm font-medium">{{ __('mxconnect.billing.max_members') }} <span class="font-normal text-ink/50">{{ __('(vide = sans plafond)') }}</span><input name="max_members" type="number" min="0" value="{{ $p->max_members }}" class="{{ $f }}"></label>
              @include('network.billing._modules', ['list' => $list, 'uid' => 'p' . $p->id])
              <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-medium text-white">{{ __('Enregistrer') }}</button></div>
            </form>
            <p class="mt-2 text-xs text-ink/50">{{ __('Le prix et la périodicité ne se modifient pas : pour un autre prix, créez un autre plan. Retirer un module met ses écrans en consultation seule dans les mutuelles concernées.') }}</p>
          </details>
          <form method="POST" action="{{ route('network.billing.plans.toggle', $p) }}" class="mt-2">@csrf
            <button class="text-xs text-pine hover:underline">{{ $p->active ? __('mxconnect.billing.deactivate') : __('mxconnect.billing.activate') }}</button>
          </form>
        </section>
      @empty
        <p class="rounded-lg border border-ink/10 bg-white px-4 py-10 text-center text-sm text-ink/40">{{ __('mxconnect.billing.no_plans') }}</p>
      @endforelse
    </div>

    <form method="POST" action="{{ route('network.billing.plans.store') }}" class="rounded-lg border border-ink/10 bg-white p-4 space-y-3 self-start">
      @csrf
      <h2 class="font-medium">{{ __('mxconnect.billing.new_plan') }}</h2>
      <input name="code" placeholder="{{ __('mxconnect.billing.code') }}" required class="w-full rounded-md border-ink/20 px-3 py-2 text-sm">
      <input name="name" placeholder="{{ __('mxconnect.billing.name') }}" required class="w-full rounded-md border-ink/20 px-3 py-2 text-sm">
      <div class="flex gap-2">
        <input name="price" type="number" step="any" min="0" placeholder="{{ __('mxconnect.billing.price') }}" required class="min-w-0 flex-1 rounded-md border-ink/20 px-3 py-2 text-sm">
        <select name="currency_id" required class="rounded-md border-ink/20 px-3 py-2 text-sm">
          @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
        </select>
      </div>
      <select name="interval" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm">
        <option value="monthly">{{ __('mxconnect.billing.int_monthly') }}</option>
        <option value="annual">{{ __('mxconnect.billing.int_annual') }}</option>
      </select>
      <label class="sr-only" for="newtier">{{ __('Gamme') }}</label>
      <select id="newtier" name="tier" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm"><option value="">{{ __('Gamme (facultatif)') }}</option>@foreach (ProductCatalog::TIERS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
      <input name="max_members" type="number" min="0" placeholder="{{ __('mxconnect.billing.max_members') }}" class="w-full rounded-md border-ink/20 px-3 py-2 text-sm">
      @include('network.billing._modules', ['list' => null, 'uid' => 'new'])
      <button class="w-full rounded-md bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-ink transition">{{ __('mxconnect.billing.add_plan') }}</button>
    </form>
  </div>

  <section class="mt-8 rounded-lg border border-ink/10 bg-white p-5">
    <h2 class="text-lg font-semibold text-navy">{{ __('Catalogue des produits MX-CONNECT') }}</h2>
    <p class="mt-1 text-sm text-ink/60">{{ __('Un seul écosystème : chaque produit s’appuie sur les mêmes comptes, mutuelles et données. Les plans ci-dessus s’appliquent aujourd’hui au produit MUTUELLE.') }}</p>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
      @foreach (ProductCatalog::PRODUCTS as $code => [$name, $desc, $state])
        <li class="rounded-lg bg-paper p-3 ring-1 ring-ink/[.06]">
          <div class="flex flex-wrap items-center justify-between gap-2"><b class="text-navy">{{ $name }}</b><span class="rounded-full px-2 py-0.5 text-xs {{ $stateTone[$state] }}">{{ __(ProductCatalog::STATES[$state]) }}</span></div>
          <p class="mt-1 text-xs text-ink/60">{{ __($desc) }}</p>
        </li>
      @endforeach
    </ul>
    <h3 class="mt-6 font-semibold text-navy">{{ __('Modules de MX-CONNECT MUTUELLE') }}</h3>
    <ul class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
      @foreach ($mods as $code => [$label, $desc])
        <li><b class="text-navy">{{ __($label) }}</b><span class="block text-xs text-ink/60">{{ __($desc) }}</span></li>
      @endforeach
    </ul>
    <p class="mt-4 text-xs text-ink/50">{{ __('Un module non inclus reste consultable par la mutuelle (ses données lui appartiennent) ; seules les saisies sont refusées. Un abonnement suspendu ou résilié met tout le back-office en consultation seule, sauf le portail prestataire, pour ne pas interrompre les soins.') }}</p>
  </section>
</x-layouts.network>
