{{-- Contrat de partenariat dans l'espace partenaire (lot PA2). --}}
<x-layouts.organization title="{{ __('Contrat de partenariat') }}">
  <x-tenant.hero icon="file" kicker="{{ $org->name }}" tone="teal">
    <x-slot:title>{{ __('Contrat de partenariat') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Les conditions de votre partenariat avec ARAILD, éditeur de MX-CONNECT.') }}</x-slot:subtitle>
  </x-tenant.hero>
  @if (! $current)
    <x-tenant.panel class="mt-6 p-6 text-sm text-ink/70">{{ __('Aucun contrat n’est encore en vigueur : l’équipe MX-CONNECT vous informera dès qu’il sera publié.') }}</x-tenant.panel>
  @else
    <x-tenant.panel class="mt-6 p-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-[#0B1F3A]">{{ $current->title }}</h2>
        <span class="text-xs text-ink/55">{{ __('Version :v du :date', ['v' => $current->version, 'date' => $current->published_at?->format('d/m/Y')]) }}</span>
      </div>
      <div class="mt-4 overflow-y-auto rounded-lg border border-ink/10 bg-mist/40 p-4 text-sm leading-relaxed text-ink/80" style="white-space:pre-line;max-height:28rem">{{ $current->body }}</div>
      @if ($acceptance)
        <p class="mt-4 rounded-lg bg-leaf-50 px-4 py-3 text-sm text-leaf-700">{{ __('Accepté le :date par :name.', ['date' => $acceptance->accepted_at->format('d/m/Y H:i'), 'name' => $acceptance->accepted_by_name]) }}</p>
      @elseif ($canAccept)
        <form method="POST" action="{{ route('org.partner.contract.accept') }}" class="mt-4 grid gap-3">@csrf
          <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="read" value="1" required class="mt-1"> <span>{{ __('J’ai lu ce contrat et je l’accepte au nom de :org.', ['org' => $org->name]) }}</span></label>
          @error('read')<p class="text-xs text-clay">{{ $message }}</p>@enderror
          <div><button class="h-10 rounded-lg bg-pine px-4 text-sm font-semibold text-white">{{ __('Accepter le contrat') }}</button></div>
        </form>
      @else
        <p class="mt-4 text-sm text-amber-800">{{ __('Le responsable du partenariat doit accepter ce contrat.') }}</p>
      @endif
    </x-tenant.panel>
  @endif
</x-layouts.organization>
