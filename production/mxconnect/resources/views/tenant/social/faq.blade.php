{{-- Questions fréquentes publiques de la mutuelle (lot C2, 2026-12-24). --}}
<x-layouts.tenant :title="__('Questions fréquentes')">
  @php
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $e = $edit;
  @endphp
  <p><a href="{{ route('social-presence.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Réseau social') }}</a></p>
  <x-tenant.hero icon="message" :kicker="__('Réseau social')" tone="brand">
    <x-slot:title>{{ __('Questions fréquentes') }}</x-slot:title>
    <x-slot:subtitle>{{ __('Les réponses aux questions que l’on vous pose souvent (droits, cotisations, démarches), publiées sur votre page et dans le centre d’aide du réseau.') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Voir sur la page publique ↗') }}</a></x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $er)<li>{{ $er }}</li>@endforeach</ul></div>@endif

  <div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-tenant.panel :title="__('Vos questions (:count)', ['count' => $entries->count()])" icon="list">
      @if ($entries->isEmpty())
        <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucune question pour l’instant.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
          @foreach ($entries as $x)
            <li class="py-3 text-sm">
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0"><b>{{ $x->question }}</b>
                  <span class="block text-xs text-ink/55">{{ $x->topicLabel() }} · {{ $x->published ? __('Publiée') : __('Masquée') }}</span></div>
                <div class="flex flex-wrap items-center gap-1 text-xs">
                  @unless ($loop->first)<form method="POST" action="{{ route('social-presence.faq.move', $x->id) }}">@csrf<input type="hidden" name="direction" value="up"><button class="rounded border border-ink/15 px-2 py-1" aria-label="{{ __('Monter') }}">↑</button></form>@endunless
                  @unless ($loop->last)<form method="POST" action="{{ route('social-presence.faq.move', $x->id) }}">@csrf<input type="hidden" name="direction" value="down"><button class="rounded border border-ink/15 px-2 py-1" aria-label="{{ __('Descendre') }}">↓</button></form>@endunless
                  <a href="{{ route('social-presence.faq.edit', $x->id) }}" class="rounded border border-ink/15 px-2 py-1">{{ __('Modifier') }}</a>
                  <form method="POST" action="{{ route('social-presence.faq.destroy', $x->id) }}" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Supprimer cette question ?')) }})">@csrf @method('DELETE')<button class="rounded border border-ink/15 px-2 py-1 text-clay">{{ __('Supprimer') }}</button></form>
                </div>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </x-tenant.panel>

    <x-tenant.panel :title="$e ? __('Modifier la question') : __('Ajouter une question')" icon="plus">
      <form method="POST" action="{{ $e ? route('social-presence.faq.update', $e->id) : route('social-presence.faq.store') }}" class="space-y-3 px-5 pb-5 sm:px-6">@csrf @if ($e) @method('PUT') @endif
        <label class="block text-sm font-medium">{{ __('Thème') }}
          <select name="topic" class="{{ $f }}">@foreach (\App\Models\Social\FaqEntry::TOPICS as $k => $v)<option value="{{ $k }}" @selected(old('topic', $e?->topic ?? 'droits') === $k)>{{ __($v) }}</option>@endforeach</select></label>
        <label class="block text-sm font-medium">{{ __('Question') }}<input name="question" required minlength="5" maxlength="200" value="{{ old('question', $e?->question) }}" class="{{ $f }}" placeholder="{{ __('Ex. : Quand mes droits commencent-ils ?') }}"></label>
        <label class="block text-sm font-medium">{{ __('Réponse') }}<textarea name="answer" required minlength="5" maxlength="3000" rows="6" class="{{ $f }}">{{ old('answer', $e?->answer) }}</textarea></label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="published" value="0"><input type="checkbox" name="published" value="1" @checked(old('published', $e?->published ?? true))> {{ __('Publier sur la page publique') }}</label>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="privacy_ack" value="1" class="mt-1" required> <span>{{ __('La réponse est générale : elle ne contient aucune donnée personnelle ni médicale (pas de nom, de cas individuel ou de diagnostic).') }}</span></label>
        <div class="flex flex-wrap gap-2">
          <button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ $e ? __('Enregistrer') : __('Ajouter la question') }}</button>
          @if ($e)<a href="{{ route('social-presence.faq.index') }}" class="rounded-md border border-ink/15 px-4 py-2 text-sm">{{ __('Annuler') }}</a>@endif
        </div>
        <p class="text-xs text-ink/50">{{ __(':n questions au plus. Pour une question personnelle, invitez la personne à vous écrire par la messagerie de votre page.', ['n' => $max]) }}</p>
      </form>
    </x-tenant.panel>
  </div>
</x-layouts.tenant>
