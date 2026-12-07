{{-- Attente de confirmation d'un paiement CamPay (VERSION 2026.12.31). Commun au back-office et au réseau social :
     styles en ligne seulement. L'état est relu auprès de CamPay par le serveur ; la page se recharge quand il est final. --}}
@php
  $msg = [
    'pending' => __('En attente : confirmez le paiement sur votre téléphone (saisissez votre code secret Mobile Money).'),
    'successful' => __('Paiement confirmé par CamPay.'),
    'failed' => __('Paiement non abouti (refusé, solde insuffisant ou annulé). Vous pouvez réessayer.'),
    'expired' => __('Toujours sans confirmation. Si vous avez validé sur votre téléphone, la confirmation arrivera d’elle-même ; sinon, réessayez.'),
  ];
  $colors = ['pending' => ['#FFF7E6', '#8A5A00'], 'successful' => ['#ECF8F0', '#1E7A3E'], 'failed' => ['#FDECEC', '#B42318'], 'expired' => ['#F2F4F7', '#475467']];
  [$bg, $fg] = $colors[$tx->status] ?? $colors['pending'];
@endphp
<div id="campay-wait" role="status" aria-live="polite" data-status="{{ $tx->status }}" data-url="{{ $statusUrl }}" data-done="{{ $doneUrl }}"
     style="margin-top:16px;border-radius:12px;padding:14px 16px;background:{{ $bg }};color:{{ $fg }};font-size:14px;line-height:1.45">
  <b>{{ __('Paiement Mobile Money de :amount XAF', ['amount' => \App\Support\Locales::number($tx->amount_minor)]) }}</b>
  <span style="display:block;margin-top:4px">{{ $msg[$tx->status] ?? $msg['pending'] }}</span>
  @if ($tx->status === 'pending' && $tx->ussd_code)
    <span style="display:block;margin-top:4px;font-size:13px">{{ __('Si aucune demande n’apparaît, composez :code sur votre téléphone.', ['code' => $tx->ussd_code]) }}</span>
  @endif
  @if ($tx->mode === 'demo')<span style="display:block;margin-top:4px;font-size:12px">{{ __('Mode démo CamPay : environnement de test.') }}</span>@endif
</div>
@if (in_array($tx->status, ['pending', 'expired'], true))
<script>
  (function () {
    var box = document.getElementById('campay-wait'); if (!box || !window.fetch) return;
    var n = 0, start = box.getAttribute('data-status');
    function tick() {
      n++;
      fetch(box.getAttribute('data-url'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
          if (j && j.status && j.status !== start) { window.location.replace(box.getAttribute('data-done') + (box.getAttribute('data-done').indexOf('?') < 0 ? '?' : '&') + 'paiement={{ $tx->id }}'); return; }
          if (n < 36) setTimeout(tick, 5000);
        }).catch(function () { if (n < 36) setTimeout(tick, 8000); });
    }
    setTimeout(tick, 4000);
  })();
</script>
@endif
