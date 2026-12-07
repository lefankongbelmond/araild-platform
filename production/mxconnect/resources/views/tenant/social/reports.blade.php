{{-- Signalements délégués à la mutuelle (lot C3b, 2026-12-26). Le nom de la personne qui signale n'est jamais montré. --}}
<x-layouts.tenant :title="__('Signalements')">
  @php
    $central = rtrim((string) config('app.url'), '/');
    $tabs = ['open' => __('À traiter'), 'resolved' => __('Traités'), 'dismissed' => __('Classés')];
    $reasons = array_map('__', \App\Models\Social\Report::REASONS);
  @endphp
  <p><a href="{{ route('social-presence.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Réseau social') }}</a></p>
  <x-tenant.hero icon="shield" :kicker="__('Réseau social')" tone="brand">
    <x-slot:title>{{ __('Signalements') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Signalements envoyés par des membres sur vos publications, celles de vos groupes et les commentaires publiés sous celles-ci. Vous pouvez masquer le contenu ; ce que vous ne traitez pas reste examiné par l’équipe de modération MX-CONNECT.') }}</x-slot:subtitle>
  </x-tenant.hero>

  <div class="mt-6 flex flex-wrap gap-2 text-sm">
    @foreach ($tabs as $k => $l)
      <a href="{{ route('social-presence.reports', ['statut' => $k]) }}" class="rounded-md px-3 py-1.5 {{ $status === $k ? 'bg-brand-700 text-white' : 'border border-ink/15 bg-white text-ink/70' }}">{{ $l }}@if ($k === 'open') ({{ $openCount }})@endif</a>
    @endforeach
  </div>

  <div class="mt-4 space-y-3">
    @forelse ($reports as $r)
      @php $target = $r->comment ?: $r->post; $pid = $r->comment?->post_id ?? $r->post_id; @endphp
      <div class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0"><span class="rounded-full bg-clay/10 px-2 py-0.5 text-xs text-clay">{{ $reasons[$r->reason] ?? $r->reason }}</span>
            <span class="ml-1 text-ink/60">{{ $r->comment_id ? __('Commentaire de :name', ['name' => $r->comment?->authorName() ?? '—']) : __('Publication de :name', ['name' => $r->post?->authorName() ?? '—']) }}</span>
            @if ($r->post?->group)<span class="text-xs text-ink/50">· {{ __('groupe « :name »', ['name' => $r->post->group->name]) }}</span>@endif</div>
          <span class="text-xs text-ink/45">{{ __('Signalé le :date', ['date' => $r->created_at->format('d/m/Y H:i')]) }}</span>
        </div>
        <blockquote class="mt-3 rounded-md bg-ink/5 px-3 py-2 whitespace-pre-line text-ink/80">{{ $target ? \Illuminate\Support\Str::limit((string) $target->body, 600) : __('(contenu supprimé)') }}</blockquote>
        @if ($r->details)<p class="mt-2 text-xs text-ink/60">{{ __('Précisions : :details', ['details' => $r->details]) }}</p>@endif
        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs">
          @if ($pid)<a href="{{ $central }}/publications/{{ $pid }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ __('Ouvrir ↗') }}</a>@endif
          @if ($r->status === 'open')
            @if ($target && in_array($target->status, ['published', 'visible'], true))
              <form method="POST" action="{{ route('social-presence.reports.hide', $r->id) }}" class="flex flex-wrap items-center gap-2">@csrf
                <input name="note" maxlength="500" placeholder="{{ __('Motif (facultatif, inscrit au journal)') }}" aria-label="{{ __('Motif') }}" class="rounded-md border border-ink/15 bg-white px-2 py-1.5">
                <button class="rounded-md bg-clay px-3 py-1.5 text-white">{{ $r->comment_id ? __('Masquer le commentaire') : __('Masquer la publication') }}</button></form>
            @else
              <span class="text-ink/50">{{ __('Contenu déjà masqué ou supprimé : l’équipe de modération clôt le signalement.') }}</span>
            @endif
          @else
            <span class="text-ink/45">{{ __(':status le :date', ['status' => $tabs[$r->status] ?? $r->status, 'date' => $r->handled_at?->format('d/m/Y H:i')]) }}</span>
            @if ($lg = $decisions[$r->id] ?? null)<span class="text-ink/60">· {{ $lg->actor_kind === 'mutual' ? __('par votre mutuelle') : __('par l’équipe MX-CONNECT') }}@if ($lg->note) — « {{ $lg->note }} »@endif</span>@endif
          @endif
        </div>
      </div>
    @empty
      <p class="rounded-lg border border-ink/10 bg-white px-4 py-10 text-center text-sm text-ink/50">{{ __('Aucun signalement dans cette catégorie.') }}</p>
    @endforelse
  </div>
  <div class="mt-4">{{ $reports->links() }}</div>
</x-layouts.tenant>
