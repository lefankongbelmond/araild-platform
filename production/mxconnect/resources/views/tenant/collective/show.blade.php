{{-- Contrat collectif : salariés, répartition des cotisations, gestion (lot E1, 2026-12-19). --}}
<x-layouts.tenant :title="$c->reference">
  @php
    $f = 'mt-1 w-full rounded-md border border-ink/15 bg-white px-3 py-2 text-sm';
    $tones = ['active' => 'bg-leaf-50 text-leaf-700', 'suspended' => 'bg-amber-50 text-amber-700', 'ended' => 'bg-mist text-ink/60'];
    $pct = rtrim(rtrim((string) $c->employer_share_percent, '0'), '.');
    $t = $split['totals'];
    $events = ['created' => __('Création'), 'updated' => __('Modification'), 'share_changed' => __('Part patronale modifiée'), 'suspended' => __('Suspension'), 'active' => __('Réactivation'), 'ended' => __('Fin du contrat')];
  @endphp
  <p><a href="{{ route('collective.index') }}" class="text-sm text-brand-700 hover:underline">{{ __('← Contrats collectifs') }}</a></p>
  <x-tenant.hero icon="library" :kicker="$c->reference" tone="brand">
    <x-slot:title>{{ $c->employer_name }}</x-slot:title>
    <x-slot:subtitle>{{ __('Formule :f · part patronale :p % · depuis le :date', ['f' => $c->guarantee?->name, 'p' => $pct, 'date' => $c->starts_on->format('d/m/Y')]) }}@if ($c->ends_on) · {{ __('terminé le :date', ['date' => $c->ends_on->format('d/m/Y')]) }}@endif</x-slot:subtitle>
    <x-slot:actions><span class="rounded-full px-3 py-1 text-xs {{ $tones[$c->status] ?? 'bg-mist' }}">{{ $c->statusLabel() }}</span>
      <a href="{{ route('collective.export', $c->id) }}" class="rounded-md border border-ink/15 bg-white px-3 py-2 text-sm">{{ __('Exporter (CSV)') }}</a></x-slot:actions>
  </x-tenant.hero>
  @if ($errors->any())<div class="mt-4 rounded-md border border-clay/30 bg-clay/5 px-4 py-3 text-sm text-clay"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if (session('import_errors'))
    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><b>{{ __('Lignes non rattachées') }}</b>
      <ul class="mt-1 list-disc pl-5">@foreach (session('import_errors') as $e)<li>{{ __('Ligne :n : :m', ['n' => $e['line'], 'm' => $e['message']]) }}</li>@endforeach</ul></div>
  @endif

  <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-tenant.kpi label="{{ __('Salariés couverts') }}" :value="$split['workers']->count()" icon="users" tone="brand"/>
    <x-tenant.kpi label="{{ __('Cotisations par échéance') }}" :value="$cur->format($t['contribution'])" icon="coins" tone="teal" hint="{{ __('Somme des cotisations des salariés') }}"/>
    <x-tenant.kpi label="{{ __('Part patronale') }}" :value="$cur->format($t['employer'])" icon="library" tone="leaf" hint="{{ __(':p % de chaque cotisation', ['p' => $pct]) }}"/>
    <x-tenant.kpi label="{{ __('Part salariale') }}" :value="$cur->format($t['worker'])" icon="user-plus" tone="violet"/>
  </div>

  <x-tenant.panel class="mt-6" :title="__('Salariés (:count)', ['count' => $split['workers']->count()])" icon="users">
    @if ($split['workers']->isEmpty())
      <p class="px-5 pb-5 text-sm text-ink/55 sm:px-6">{{ __('Aucun salarié rattaché pour l’instant.') }}</p>
    @else
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($split['workers'] as $w)
          @php $r = $split['rows'][$w->id]; @endphp
          <li class="py-3 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0"><b>{{ $w->member?->last_name }} {{ $w->member?->first_name }}</b>
                <span class="block text-xs text-ink/55">{{ __('Matricule :n', ['n' => $w->employee_number]) }} · @if ($w->member)<a href="{{ route('members.show', $w->member) }}" class="text-pine hover:underline">{{ $w->member->member_code }}</a>@endif · {{ __('depuis le :date', ['date' => $w->joined_on->format('d/m/Y')]) }}</span></div>
              <div class="text-right text-xs">
                @if ($r['subscription'])
                  <div><span class="text-ink/50">{{ __('Cotisation') }}</span> <b class="tabular-nums">{{ $cur->format($r['contribution']) }}</b></div>
                  <div class="text-ink/60">{{ __('employeur :a · salarié :b', ['a' => $cur->format($r['employer']), 'b' => $cur->format($r['worker'])]) }}</div>
                @else
                  <span class="text-amber-700">{{ __('Plus de souscription en vigueur à cette formule') }}</span>
                @endif
              </div>
            </div>
            @if ($canWorkers)
              <details class="mt-1">
                <summary class="cursor-pointer text-xs text-ink/55">{{ __('Enregistrer la sortie') }}</summary>
                <form method="POST" action="{{ route('collective.detach', $w->id) }}" class="mt-2 grid gap-2 sm:grid-cols-3">@csrf
                  <label class="block text-xs">{{ __('Date de sortie') }}<input type="date" name="left_on" value="{{ today()->toDateString() }}" class="{{ $f }}"></label>
                  <label class="block text-xs sm:col-span-2">{{ __('Motif') }}<input name="note" required minlength="5" maxlength="300" class="{{ $f }}"></label>
                  <div><button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Sortir du contrat') }}</button></div>
                </form>
              </details>
            @endif
          </li>
        @endforeach
      </ul>
      <p class="border-t border-ink/5 px-5 py-3 text-xs text-ink/50 sm:px-6">{{ __('Montants par échéance de la formule. Les cotisations s’encaissent au guichet, ou par un appel groupé à l’employeur (ci-dessous) dont la mutuelle enregistre les versements.') }}</p>
    @endif
  </x-tenant.panel>

  @if ($requests->isNotEmpty())
    @php $rt = ['pending' => 'bg-amber-50 text-amber-700', 'applied' => 'bg-leaf-50 text-leaf-700', 'rejected' => 'bg-clay/10 text-clay', 'withdrawn' => 'bg-mist text-ink/60']; @endphp
    <x-tenant.panel class="mt-6" :title="__('Demandes de l’entreprise')" icon="inbox">
      <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
        @foreach ($requests as $r)
          <li class="py-3 text-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0"><b>{{ $r->kindLabel() }}</b> · {{ $r->personName() }}@if ($r->employeeNumber()) <span class="text-xs text-ink/55">({{ __('Matricule :n', ['n' => $r->employeeNumber()]) }})</span>@endif
                <span class="block text-xs text-ink/55">{{ __('Demandée le :date', ['date' => $r->created_at->format('d/m/Y')]) }}@if ($r->requested_by_name) · {{ $r->requested_by_name }}@endif @if ($r->effective_on) · {{ __('à compter du :date', ['date' => $r->effective_on->format('d/m/Y')]) }}@endif</span>
                @if ($r->kind === 'add' && $r->payload)<span class="block text-xs text-ink/55">{{ __('Né(e) le :date', ['date' => \Illuminate\Support\Carbon::parse($r->payload['birth_date'])->format('d/m/Y')]) }} · {{ ($r->payload['sex'] ?? '') === 'M' ? __('Masculin') : __('Féminin') }}@if (! empty($r->payload['phone'])) · {{ $r->payload['phone'] }}@endif</span>@endif
                @if ($r->note)<span class="block text-xs text-ink/70">{{ __('Message :') }} {{ $r->note }}</span>@endif
                @if ($r->decision_note)<span class="block text-xs text-ink/70">{{ __('Réponse :') }} {{ $r->decision_note }}</span>@endif</div>
              <span class="rounded-full px-2 py-0.5 text-xs {{ $rt[$r->status] ?? 'bg-mist' }}">{{ $r->statusLabel() }}</span>
            </div>
            @if ($canDecide && $r->status === 'pending')
              <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('collective.requests.decide', $r->id) }}" class="flex flex-wrap items-end gap-2">@csrf<input type="hidden" name="decision" value="apply">
                  @if ($r->kind === 'add')
                    <label class="min-w-0 flex-1 text-xs">{{ __('Code de l’adhérent à rattacher') }}<input name="member_code" required maxlength="40" class="{{ $f }}"></label>
                  @endif
                  <button class="rounded-md bg-pine px-3 py-2 text-sm font-semibold text-white hover:bg-navy">{{ $r->kind === 'add' ? __('Rattacher') : __('Appliquer le retrait') }}</button>
                </form>
                <form method="POST" action="{{ route('collective.requests.decide', $r->id) }}" class="flex flex-wrap items-end gap-2">@csrf<input type="hidden" name="decision" value="reject">
                  <label class="min-w-0 flex-1 text-xs">{{ __('Motif du refus') }}<input name="note" required minlength="5" maxlength="500" class="{{ $f }}"></label>
                  <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Refuser') }}</button>
                </form>
              </div>
              @if ($r->kind === 'add')<p class="mt-1 text-xs text-ink/50">{{ __('Inscrivez d’abord la personne et sa souscription à la formule du contrat si elle n’est pas encore adhérente, puis indiquez son code.') }}</p>@endif
            @endif
          </li>
        @endforeach
      </ul>
    </x-tenant.panel>
  @endif

  @if ($calls !== null)
    @php $ct = ['issued' => 'bg-amber-50 text-amber-700', 'partial' => 'bg-brand-50 text-brand-700', 'paid' => 'bg-leaf-50 text-leaf-700', 'cancelled' => 'bg-mist text-ink/60']; @endphp
    <x-tenant.panel class="mt-6" :title="__('Appels de cotisation à l’employeur')" icon="coins">
      @if ($calls->isEmpty())
        <p class="px-5 pb-4 text-sm text-ink/60 sm:px-6">{{ __('Aucun appel pour l’instant.') }}</p>
      @else
        <ul class="divide-y divide-ink/5 px-5 pb-4 sm:px-6">
          @foreach ($calls as $x)
            <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
              <a href="{{ route('collective.calls.show', $x['call']->id) }}" class="min-w-0 hover:underline"><span class="font-mono text-xs">{{ $x['call']->reference }}</span>
                · {{ __('échéances du :a au :b', ['a' => $x['call']->period_from->format('d/m/Y'), 'b' => $x['call']->period_to->format('d/m/Y')]) }}
                <span class="block text-xs text-ink/55">{{ __('Appelé :a · réglé :b', ['a' => $cur->format($x['called']), 'b' => $cur->format($x['paid'])]) }}@if ($x['call']->pay_by) · {{ __('à régler avant le :date', ['date' => $x['call']->pay_by->format('d/m/Y')]) }}@endif</span></a>
              <span class="rounded-full px-2 py-0.5 text-xs {{ $ct[$x['state']] ?? 'bg-mist' }}">{{ \App\Models\Tenant\CollectiveCall::statusLabel($x['state']) }}</span>
            </li>
          @endforeach
        </ul>
      @endif
      @if ($canCall && $c->status === 'active')
        <form method="POST" action="{{ route('collective.calls.store', $c->id) }}" class="grid gap-3 border-t border-ink/5 px-5 py-4 sm:grid-cols-2 sm:px-6">@csrf
          <p class="text-sm font-semibold sm:col-span-2">{{ __('Émettre un appel') }}</p>
          <label class="block text-sm font-medium">{{ __('Échéances du') }}<input type="date" name="period_from" required value="{{ old('period_from', today()->startOfMonth()->toDateString()) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('au') }}<input type="date" name="period_to" required value="{{ old('period_to', today()->endOfMonth()->toDateString()) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Montant appelé') }}<select name="scope" class="{{ $f }}">@foreach (\App\Models\Tenant\CollectiveCall::SCOPES as $k => $v)<option value="{{ $k }}" @selected(old('scope') === $k)>{{ __($v) }}</option>@endforeach</select></label>
          <label class="block text-sm font-medium">{{ __('À régler avant le') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input type="date" name="pay_by" value="{{ old('pay_by') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Message à l’employeur') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="note" maxlength="500" value="{{ old('note') }}" class="{{ $f }}"></label>
          <div class="sm:col-span-2"><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Émettre l’appel') }}</button></div>
          <p class="text-xs text-ink/50 sm:col-span-2">{{ __('L’appel reprend les échéances non réglées des salariés actifs dont la date tombe dans la période, sauf celles déjà appelées. Les montants sont ceux des échéanciers ; actualisez-les d’abord pour une période à venir.') }}</p>
        </form>
      @endif
    </x-tenant.panel>
  @endif

  @if ($canWorkers && $c->status === 'active')
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <x-tenant.panel :title="__('Rattacher un salarié')" icon="user-plus">
        <form method="POST" action="{{ route('collective.attach', $c->id) }}" class="grid gap-3 p-5 sm:grid-cols-2 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Code adhérent') }}<input name="member_code" required maxlength="40" value="{{ old('member_code') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Matricule') }}<input name="employee_number" required maxlength="40" value="{{ old('employee_number') }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Rattaché le') }}<input type="date" name="joined_on" value="{{ old('joined_on', today()->toDateString()) }}" class="{{ $f }}"></label>
          <div class="flex items-end"><button class="rounded-md bg-pine px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy">{{ __('Rattacher') }}</button></div>
          <p class="text-xs text-ink/50 sm:col-span-2">{{ __('L’adhérent doit déjà exister et avoir une souscription validée à la formule « :f ».', ['f' => $c->guarantee?->name]) }}</p>
        </form>
      </x-tenant.panel>
      <x-tenant.panel :title="__('Importer une liste')" icon="file">
        <form method="POST" action="{{ route('collective.import', $c->id) }}" enctype="multipart/form-data" class="p-5 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Fichier CSV') }}<input type="file" name="file" required accept=".csv,text/csv,text/plain" class="mt-1 block w-full min-w-0 text-sm"></label>
          <p class="mt-2 text-xs text-ink/50">{{ __('Une ligne par salarié : matricule ; code adhérent ; date de rattachement facultative (JJ/MM/AAAA). 500 lignes au plus. Chaque ligne est vérifiée comme un rattachement manuel.') }}</p>
          <button class="mt-3 rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Importer') }}</button>
        </form>
      </x-tenant.panel>
    </div>
  @endif

  @if ($canEdit && $c->status !== 'ended')
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <x-tenant.panel :title="__('Modifier le contrat')" icon="lock">
        <form method="POST" action="{{ route('collective.update', $c->id) }}" class="grid gap-3 p-5 sm:grid-cols-2 sm:px-6">@csrf
          <label class="block text-sm font-medium">{{ __('Part patronale (% de la cotisation)') }}<input name="employer_share_percent" type="number" min="0" max="100" step="0.01" required value="{{ old('employer_share_percent', $c->employer_share_percent) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Contact RH') }}<input name="contact_name" maxlength="160" value="{{ old('contact_name', $c->contact_name) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('E-mail du contact') }}<input type="email" name="contact_email" maxlength="180" value="{{ old('contact_email', $c->contact_email) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium">{{ __('Téléphone du contact') }}<input name="contact_phone" maxlength="40" value="{{ old('contact_phone', $c->contact_phone) }}" class="{{ $f }}"></label>
          <label class="block text-sm font-medium sm:col-span-2">{{ __('Notes internes') }}<textarea name="notes" maxlength="2000" rows="2" class="{{ $f }}">{{ old('notes', $c->notes) }}</textarea></label>
          <div><button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Enregistrer') }}</button></div>
        </form>
      </x-tenant.panel>
      <x-tenant.panel :title="__('Statut du contrat')" icon="alert">
        <div class="space-y-4 p-5 sm:px-6">
          @if ($c->status === 'suspended')
            <form method="POST" action="{{ route('collective.status', $c->id) }}">@csrf<input type="hidden" name="status" value="active">
              <button class="rounded-md bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-navy">{{ __('Réactiver le contrat') }}</button></form>
          @else
            <form method="POST" action="{{ route('collective.status', $c->id) }}" class="flex flex-wrap items-end gap-2">@csrf<input type="hidden" name="status" value="suspended">
              <label class="min-w-0 flex-1 text-sm">{{ __('Motif de la suspension') }}<input name="note" required minlength="5" maxlength="500" class="{{ $f }}"></label>
              <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Suspendre') }}</button></form>
          @endif
          <form method="POST" action="{{ route('collective.status', $c->id) }}" class="flex flex-wrap items-end gap-2" onsubmit="return window.confirm({{ \Illuminate\Support\Js::from(__('Terminer ce contrat ? Tous les salariés en sortent aujourd’hui ; l’historique est conservé.')) }})">@csrf<input type="hidden" name="status" value="ended">
            <label class="min-w-0 flex-1 text-sm">{{ __('Motif de la fin du contrat') }}<input name="note" required minlength="5" maxlength="500" class="{{ $f }}"></label>
            <button class="rounded-md border border-ink/15 px-3 py-2 text-sm text-clay">{{ __('Terminer') }}</button></form>
          <p class="text-xs text-ink/50">{{ __('Les souscriptions des salariés ne changent pas : seul le rattachement au contrat est concerné.') }}</p>
        </div>
      </x-tenant.panel>
    </div>
  @endif

  @if ($left->isNotEmpty())
    <x-tenant.panel class="mt-6" :title="__('Anciens salariés')" icon="history">
      <ul class="divide-y divide-ink/5 px-5 pb-4 text-xs sm:px-6">
        @foreach ($left as $w)<li class="py-2">{{ $w->member?->last_name }} {{ $w->member?->first_name }} · {{ __('Matricule :n', ['n' => $w->employee_number]) }} · {{ __('du :a au :b', ['a' => $w->joined_on->format('d/m/Y'), 'b' => $w->left_on?->format('d/m/Y')]) }}@if ($w->leave_note) · {{ $w->leave_note }}@endif</li>@endforeach
      </ul>
    </x-tenant.panel>
  @endif

  @if (! empty($c->history))
    <x-tenant.panel class="mt-6" :title="__('Historique')" icon="history">
      <ul class="space-y-1 px-5 pb-4 text-xs text-ink/70 sm:px-6">
        @foreach (array_reverse($c->history) as $h)<li>{{ \Illuminate\Support\Carbon::parse($h['at'])->format('d/m/Y H:i') }} · {{ $events[$h['event']] ?? $h['event'] }}@if (! empty($h['by'])) · {{ $h['by'] }}@endif @if (! empty($h['note'])) · {{ $h['note'] }}@endif</li>@endforeach
      </ul>
    </x-tenant.panel>
  @endif
</x-layouts.tenant>
