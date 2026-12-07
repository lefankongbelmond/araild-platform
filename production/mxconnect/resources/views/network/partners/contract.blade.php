{{-- Contrat type de partenariat, versionné (lot PA2). --}}
@php $field = 'mt-1 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm'; @endphp
<x-layouts.network title="{{ __('Contrat partenaire') }}">
  <h1 class="text-2xl font-semibold tracking-tight">{{ __('Contrat de partenariat') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ __('Contrat type accepté par chaque partenaire dans son espace. Une version publiée est figée ; une nouvelle version doit être acceptée à nouveau. Le texte doit être validé juridiquement avant publication : une version contenant « À COMPLÉTER » ne peut pas être publiée.') }}</p>

  <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-ink/[.06]">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
      <h2 class="text-lg font-bold text-navy">{{ __('Versions') }}</h2>
      @if ($canEdit)<a href="{{ route('network.partners.contract', ['nouveau' => 1]) }}#editeur" class="rounded-xl border border-ink/15 px-3 py-2 text-sm font-semibold text-navy">{{ __('Nouvelle version') }}</a>@endif
    </div>
    @foreach ($versions as $v)
      <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/5 px-5 py-3 text-sm sm:px-6">
        <div class="min-w-0"><b>{{ $v->version }}</b> · {{ $v->title }}
          <span class="ml-2 rounded-full px-2 py-0.5 text-xs {{ $v->status === 'published' ? 'bg-leaf-50 text-leaf-700' : 'bg-mist text-ink/60' }}">{{ __(\App\Models\Partner\PartnerContractVersion::STATUSES[$v->status] ?? $v->status) }}</span>
          <div class="text-xs text-ink/55">@if($v->published_at){{ __('publiée le :date', ['date' => $v->published_at->format('d/m/Y')]) }} · @endif{{ __(':n acceptation(s)', ['n' => (int) ($accepted[$v->id] ?? 0)]) }}@if($v->updated_by_name) · {{ $v->updated_by_name }}@endif</div></div>
        <div class="flex flex-wrap gap-2">
          @if ($v->status === 'draft' && $canEdit)
            <a href="{{ route('network.partners.contract', ['modifier' => $v->id]) }}#editeur" class="h-9 rounded-xl border border-ink/15 px-3 py-2 text-sm text-navy">{{ __('Modifier') }}</a>
            <form method="POST" action="{{ route('network.partners.contract.publish', $v->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Publier cette version ? Elle sera figée et remplacera la version en vigueur.')) }})">@csrf
              <button class="h-9 rounded-xl bg-navy px-3 text-sm font-semibold text-white">{{ __('Publier') }}</button></form>
          @endif
        </div>
      </div>
    @endforeach
  </section>

  @if ($canEdit && ($edit || request()->boolean('nouveau')))
    <section id="editeur" class="mt-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-ink/[.06] sm:p-6">
      <h2 class="text-lg font-bold text-navy">{{ $edit ? __('Modifier le brouillon :v', ['v' => $edit->version]) : __('Nouvelle version') }}</h2>
      <form method="POST" action="{{ route('network.partners.contract.save') }}" class="mt-3 grid gap-3">@csrf
        @if ($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
        <div class="grid gap-3 sm:grid-cols-2">
          <label class="block text-sm font-medium">{{ __('Numéro de version') }}<input name="version" required maxlength="20" value="{{ old('version', $edit?->version) }}" placeholder="1.1" class="{{ $field }} h-10"></label>
          <label class="block text-sm font-medium">{{ __('Titre') }}<input name="title" required maxlength="180" value="{{ old('title', $edit?->title) }}" class="{{ $field }} h-10"></label>
        </div>
        <label class="block text-sm font-medium">{{ __('Texte du contrat') }}<textarea name="body" required rows="16" maxlength="60000" class="{{ $field }} py-2">{{ old('body', $edit?->body) }}</textarea></label>
        @error('body')<p class="text-xs text-clay">{{ $message }}</p>@enderror
        <div><button class="h-10 rounded-xl bg-navy px-4 text-sm font-semibold text-white">{{ __('Enregistrer le brouillon') }}</button></div>
      </form>
    </section>
  @endif
</x-layouts.network>
