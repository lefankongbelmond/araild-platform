{{-- Publications retenues par l'anti-spam (lot C3b, 2026-12-26). --}}
@php $central = rtrim(config('app.url'), '/'); $days = \App\Services\Social\SpamGuard::setting('spam_link_hold_days'); @endphp
<x-layouts.network title="{{ __('Publications retenues') }}">
  <a href="{{ route('network.moderation.index') }}" class="text-sm text-pine hover:underline">{{ __('← Modération') }}</a>
  <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ __('Publications retenues') }}</h1>
  <p class="mt-1 text-sm text-ink/60">{{ trans_choice('Publications avec lien de comptes créés depuis moins de :count jour, en attente de vérification. Elles ne sont visibles par personne tant qu’elles ne sont pas publiées.|Publications avec lien de comptes créés depuis moins de :count jours, en attente de vérification. Elles ne sont visibles par personne tant qu’elles ne sont pas publiées.', $days, ['count' => $days]) }}</p>
  <div class="mt-6 space-y-3">
    @forelse ($posts as $p)
      @php $acc = $p->account; @endphp
      <div class="rounded-lg border border-ink/10 bg-white p-4 text-sm">
        <div class="flex flex-wrap justify-between gap-2">
          <div><b>{{ $p->authorName() }}</b>
            @if ($p->group)<span class="text-ink/60">· {{ __('groupe « :name »', ['name' => $p->group->name]) }}</span>@endif
            @if ($acc)<span class="text-xs text-ink/45">· {{ __('compte créé le :date', ['date' => $acc->created_at?->format('d/m/Y H:i')]) }}</span>@endif</div>
          <span class="text-xs text-ink/45">{{ __('Envoyée le :date', ['date' => $p->created_at->format('d/m/Y H:i')]) }}</span>
        </div>
        <blockquote class="mt-3 border-l-4 border-ink/10 pl-3 whitespace-pre-line text-ink/80">{{ \Illuminate\Support\Str::limit((string) $p->body, 800) }}</blockquote>
        @if ($p->link_url)<p class="mt-2 break-all text-xs text-ink/60">{{ __('Lien : :url', ['url' => $p->link_url]) }}</p>@endif
        @if ($p->media_count)<p class="mt-1 text-xs text-ink/50">{{ __('Contient des photos ou une vidéo.') }}</p>@endif
        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs">
          <form method="POST" action="{{ route('network.moderation.held.decide', $p) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="rounded bg-pine px-3 py-1.5 text-white">{{ __('Publier') }}</button></form>
          <form method="POST" action="{{ route('network.moderation.held.decide', $p) }}" class="flex flex-wrap items-center gap-2">@csrf<input type="hidden" name="decision" value="reject">
            <input name="note" required minlength="5" maxlength="500" placeholder="{{ __('Motif du refus (envoyé à l’auteur)') }}" aria-label="{{ __('Motif du refus') }}" class="rounded border border-ink/15 px-2 py-1.5">
            <button class="rounded bg-clay px-3 py-1.5 text-white">{{ __('Refuser') }}</button></form>
          @if ($acc)<a href="{{ $central }}/u/{{ $acc->id }}" target="_blank" rel="noopener" class="text-pine hover:underline">{{ __('Profil de l’auteur ↗') }}</a>@endif
        </div>
      </div>
    @empty
      <p class="rounded-lg border border-ink/10 bg-white px-4 py-10 text-center text-sm text-ink/45">{{ __('Aucune publication en attente.') }}</p>
    @endforelse
  </div>
  <div class="mt-4">{{ $posts->links() }}</div>
</x-layouts.network>
