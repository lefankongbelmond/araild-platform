<?php

namespace App\Http\Controllers\Social;

use App\Models\Social\PushSubscription;
use App\Services\Social\PushService;
use App\Services\Social\WebPush;
use Illuminate\Http\Request;

/**
 * Lot N1 : appareils qui reçoivent les notifications du réseau social.
 * L'abonnement vient du navigateur (après l'accord de la personne) ; le serveur n'envoie qu'aux
 * services de push connus des navigateurs (WebPush::HOSTS).
 */
class PushController extends SocialController
{
    public function subscribe(Request $request, PushService $svc)
    {
        abort_unless(PushService::enabled(), 404);
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
            'keys.auth' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
        ]);
        if (! WebPush::allowedEndpoint($data['endpoint'])) {
            return response()->json(['message' => __('Ce service de notifications n’est pas pris en charge.')], 422);
        }
        $p256dh = rtrim($data['keys']['p256dh'], '=');
        $auth = rtrim($data['keys']['auth'], '=');
        if (strlen(WebPush::b64d($p256dh)) !== 65 || strlen(WebPush::b64d($auth)) < 16) {
            return response()->json(['message' => __('Ce service de notifications n’est pas pris en charge.')], 422);
        }
        $sub = $svc->subscribe($this->viewer(), $data['endpoint'], $p256dh, $auth, $request->userAgent());

        return response()->json(['ok' => true, 'id' => $sub->id, 'message' => __('Les notifications sont activées sur cet appareil.')]);
    }

    public function unsubscribe(Request $request, PushService $svc)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);
        $svc->unsubscribe($this->viewer(), $data['endpoint']);

        return response()->json(['ok' => true, 'message' => __('Les notifications sont désactivées sur cet appareil.')]);
    }

    public function test(Request $request, PushService $svc)
    {
        abort_unless(PushService::enabled(), 404);
        $r = $svc->test($this->viewer());
        $msg = $r['sent'] ? trans_choice('Notification d’essai envoyée à :count appareil.|Notification d’essai envoyée à :count appareils.', $r['sent'], ['count' => $r['sent']])
            : __('Aucun appareil n’a pu être prévenu. Réactivez les notifications sur l’appareil concerné.');
        if ($request->expectsJson()) {
            return response()->json(['ok' => $r['sent'] > 0, 'message' => $msg]);
        }

        return redirect()->to(route('social.settings') . '#appareils')->with($r['sent'] ? 'ok' : 'error', $msg);
    }

    public function preview(Request $request, int $device)
    {
        $sub = PushSubscription::where('public_account_id', $this->viewer()->id)->findOrFail($device);
        $sub->forceFill(['show_preview' => $request->boolean('show_preview')])->save();

        return redirect()->to(route('social.settings') . '#appareils')->with('ok', __('Réglage enregistré.'));
    }

    public function remove(int $device)
    {
        PushSubscription::where('public_account_id', $this->viewer()->id)->findOrFail($device)->delete();

        return redirect()->to(route('social.settings') . '#appareils')->with('ok', __('Appareil retiré : il ne recevra plus de notifications.'));
    }
}
