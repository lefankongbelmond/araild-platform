@php use App\Models\Central\Organization; @endphp
<x-layouts.network :title="__('Organisations')">
  <div>
    <p class="text-xs font-semibold uppercase tracking-[.14em] text-leaf-600">{{ __('Réseau MX-CONNECT') }}</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight text-navy sm:text-3xl">{{ __('Organisations') }}</h1>
    <p class="mt-1 max-w-3xl text-sm text-ink/60">{{ __('Fédérations et réseaux mutualistes, entreprises et employeurs, partenaires commerciaux. Une mutuelle n’est rattachée à une fédération qu’avec l’accord de son administrateur ; la fédération ne verra jamais de données nominatives ni médicales.') }}</p>
  </div>

  <div class="mt-5 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('network.organizations.index') }}" class="rounded-full px-3 py-1.5 {{ $type ? 'bg-white ring-1 ring-ink/10 text-ink/70' : 'bg-navy text-white' }}">{{ __('Toutes') }} ({{ $counts->sum() }})</a>
    @foreach (Organization::TYPES as $k => $label)
      <a href="{{ route('network.organizations.index', ['type' => $k]) }}" class="rounded-full px-3 py-1.5 {{ $type === $k ? 'bg-navy text-white' : 'bg-white ring-1 ring-ink/10 text-ink/70' }}">{{ __($label) }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
  </div>

  <form method="GET" class="mt-4 flex flex-wrap gap-2">
    @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
    <label class="sr-only" for="q">{{ __('Rechercher') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('Nom ou sigle') }}" class="h-10 min-w-0 flex-1 rounded-xl border border-ink/10 bg-white px-3 text-sm max-w-sm">
    <button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Rechercher') }}</button>
  </form>

  <section class="mt-5 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    @if ($orgs->isEmpty())
      <p class="px-5 py-8 text-center text-sm text-ink/55 sm:px-6">{{ __('Aucune organisation enregistrée pour le moment.') }}</p>
    @else
      <ul class="divide-y divide-ink/5">
        @foreach ($orgs as $o)
          <li class="px-5 py-4 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="min-w-0">
                <a href="{{ route('network.organizations.show', $o->id) }}" class="font-semibold text-navy hover:underline">{{ $o->name }}@if ($o->short_name) <span class="font-normal text-ink/50">({{ $o->short_name }})</span>@endif</a>
                <div class="text-xs text-ink/55">{{ $o->typeLabel() }}@if ($o->level) · {{ __(Organization::LEVELS[$o->level] ?? $o->level) }}@endif @if ($o->country) · {{ $o->country->name }}@endif @if ($o->city) · {{ $o->city }}@endif</div>
              </div>
              <div class="flex flex-wrap items-center gap-2 text-xs">
                @if ($o->status === 'suspended')<span class="rounded-full bg-mist px-2 py-0.5 text-ink/60">{{ __('Suspendue') }}</span>@else<span class="rounded-full bg-leaf-50 px-2 py-0.5 text-leaf-700">{{ __('Active') }}</span>@endif
                @if ($o->isFederation())
                  <span class="text-ink/55">{{ trans_choice(':count mutuelle affiliée|:count mutuelles affiliées', $o->active_links_count, ['count' => $o->active_links_count]) }}</span>
                  @if ($o->pending_links_count)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ trans_choice(':count demande en attente|:count demandes en attente', $o->pending_links_count, ['count' => $o->pending_links_count]) }}</span>@endif
                @endif
              </div>
            </div>
          </li>
        @endforeach
      </ul>
      <div class="px-5 py-3 sm:px-6">{{ $orgs->links() }}</div>
    @endif
  </section>

  @if ($canEdit)
    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Ajouter une organisation') }}</h2>
      <form method="POST" action="{{ route('network.organizations.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
        @include('network.organizations._fields', ['org' => null])
        <div class="flex items-end"><button class="h-10 rounded-xl bg-gradient-to-r from-leaf-500 to-leaf-600 px-5 text-sm font-bold text-white shadow-lg shadow-leaf-500/25">{{ __('Enregistrer') }}</button></div>
      </form>
      <p class="mt-3 text-xs text-ink/50">{{ __('Le type ne peut plus être changé ensuite : il détermine le produit (Fédération, Entreprise, Partenaires).') }}</p>
    </section>
  @endif
</x-layouts.network>
