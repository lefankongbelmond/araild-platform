<?php

/*
 * Lot N1 (2027-01-03) : notifications « push » du réseau social sur les appareils (Web Push).
 * Le contenu est vérifié en le DÉCHIFFRANT avec la clé privée du « navigateur » du test (RFC 8291),
 * et le jeton VAPID en vérifiant sa signature ES256 avec la clé publique du serveur.
 */

use App\Models\Social\PushSubscription;
use App\Models\Social\SocialNotification;
use App\Services\Social\NotificationService;
use App\Services\Social\PushService;
use App\Services\Social\WebPush;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

/** Clés d'un « navigateur » de test : [clé privée, p256dh, auth]. */
function pushBrowserKeys(): array
{
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

    return [$k, WebPush::b64e(WebPush::rawPublic($k)), WebPush::b64e(random_bytes(16))];
}

/** Déchiffrement RFC 8291 côté navigateur. */
function pushDecrypt(string $body, $uaPrivate, string $p256dh, string $auth): string
{
    $salt = substr($body, 0, 16);
    $idlen = ord($body[20]);
    $asPublic = substr($body, 21, $idlen);
    $data = substr($body, 21 + $idlen);
    $uaPublic = WebPush::b64d($p256dh);
    $ecdh = openssl_pkey_derive(openssl_pkey_get_public(WebPush::pemFromRaw($asPublic)), $uaPrivate, 32);
    $ikm = hash_hkdf('sha256', $ecdh, 32, "WebPush: info\0" . $uaPublic . $asPublic, WebPush::b64d($auth));
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $plain = openssl_decrypt(substr($data, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($data, -16));
    expect($plain)->not->toBeFalse()->and(substr($plain, -1))->toBe("\x02");

    return substr($plain, 0, -1);
}

/** Vérifie la signature ES256 du jeton VAPID avec la clé publique du serveur. */
function pushVerifyJwt(string $jwt): array
{
    [$h, $c, $sig] = explode('.', $jwt);
    $raw = WebPush::b64d($sig);
    $int = fn ($b) => (ord(($b = ltrim($b, "\0"))[0] ?? "\0") & 0x80 ? "\0" . $b : $b);
    [$r, $s] = [$int(substr($raw, 0, 32)), $int(substr($raw, 32))];
    $der = "\x30" . chr(4 + strlen($r) + strlen($s)) . "\x02" . chr(strlen($r)) . $r . "\x02" . chr(strlen($s)) . $s;
    $ok = openssl_verify("$h.$c", $der, WebPush::pemFromRaw(WebPush::b64d(WebPush::publicKey())), OPENSSL_ALGO_SHA256);
    expect($ok)->toBe(1);

    return json_decode(WebPush::b64d($c), true);
}

beforeEach(function () {
    WebPush::forgetKeys();
});

it('enregistre un appareil seulement pour un service de push connu et le rattache au dernier compte', function () {
    [$awa, $bello] = [account('Awa'), account('Bello')];
    [, $p256dh, $auth] = pushBrowserKeys();
    $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

    $this->actingAs($awa, 'member')->postJson(route('social.push.subscribe'), ['endpoint' => 'https://evil.example.com/x', 'keys' => ['p256dh' => $p256dh, 'auth' => $auth]])
        ->assertStatus(422);
    $this->postJson(route('social.push.subscribe'), ['endpoint' => 'https://127.0.0.1/x', 'keys' => ['p256dh' => $p256dh, 'auth' => $auth]])->assertStatus(422);
    $this->postJson(route('social.push.subscribe'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => $p256dh, 'auth' => 'court']])->assertStatus(422);
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36')
        ->postJson(route('social.push.subscribe'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => $p256dh, 'auth' => $auth]])->assertOk();
    $sub = PushSubscription::sole();
    expect($sub->public_account_id)->toBe($awa->id)->and($sub->device)->toBe('Android · Chrome')->and($sub->vapid_key)->toBe(WebPush::keyId());

    // Même navigateur, autre compte connecté : l'appareil change de propriétaire (jamais deux comptes).
    $this->actingAs($bello, 'member')->postJson(route('social.push.subscribe'), ['endpoint' => $endpoint, 'keys' => ['p256dh' => $p256dh, 'auth' => $auth]])->assertOk();
    expect(PushSubscription::count())->toBe(1)->and(PushSubscription::sole()->public_account_id)->toBe($bello->id);

    // Un autre compte ne peut ni retirer ni régler cet appareil.
    $this->actingAs($awa, 'member')->post(route('social.push.remove', $sub->id))->assertNotFound();
    $this->post(route('social.push.preview', $sub->id), ['show_preview' => 0])->assertNotFound();
    $this->actingAs($bello, 'member')->post(route('social.push.preview', $sub->id), ['show_preview' => 0])->assertRedirect();
    expect($sub->fresh()->show_preview)->toBeFalse();
    $this->postJson(route('social.push.unsubscribe'), ['endpoint' => $endpoint])->assertOk();
    expect(PushSubscription::count())->toBe(0);

    // Page Paramètres : section des appareils ; gabarit : clé du serveur et nombre de non lues.
    $this->get(route('social.settings'))->assertOk()->assertSee('id="appareils"', false)->assertSee('id="mx-push"', false)
        ->assertSee(WebPush::publicKey())->assertSee('data-unread="0"', false);
});

it('envoie un message chiffré et signé, regroupe les notifications et retire un abonnement expiré', function () {
    $awa = account('Awa');
    [$priv, $p256dh, $auth] = pushBrowserKeys();
    app(PushService::class)->subscribe($awa, 'https://fcm.googleapis.com/fcm/send/xyz', $p256dh, $auth, null);
    [$priv2, $p2, $a2] = pushBrowserKeys();
    app(PushService::class)->subscribe($awa, 'https://updates.push.services.mozilla.com/wpush/v2/def', $p2, $a2, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0');
    PushSubscription::where('endpoint_hash', hash('sha256', 'https://updates.push.services.mozilla.com/wpush/v2/def'))->update(['show_preview' => false]);

    $GLOBALS['push_status'] = 201;
    $sent = [];
    Http::fake(function (HttpRequest $r) use (&$sent) {
        $sent[] = $r;

        return Http::response('', $GLOBALS['push_status']);
    });

    $notifier = app(NotificationService::class);
    $notifier->notify($awa, 'message', 'Nouvelle réponse de la Mutuelle Espoir', 'Votre demande a été examinée.', '/messages/4');
    $notifier->notify($awa, 'follow', 'Bello vous suit');
    expect(PushSubscription::whereNotNull('pending_since')->count())->toBe(2);

    expect(app(PushService::class)->flush())->toBe(2)->and($sent)->toHaveCount(2);   // un seul envoi par appareil
    expect(PushSubscription::whereNotNull('pending_since')->count())->toBe(0);

    $fcm = collect($sent)->first(fn ($r) => str_contains($r->url(), 'fcm.googleapis.com'));
    expect($fcm->header('Content-Encoding')[0])->toBe('aes128gcm')->and($fcm->header('TTL')[0])->toBe('86400');
    preg_match('/^vapid t=([^,]+), k=(.+)$/', $fcm->header('Authorization')[0], $m);
    expect($m[2])->toBe(WebPush::publicKey());
    $claims = pushVerifyJwt($m[1]);
    expect($claims['aud'])->toBe('https://fcm.googleapis.com')->and($claims['exp'])->toBeGreaterThan(time());

    $last = SocialNotification::where('public_account_id', $awa->id)->orderByDesc('id')->first();
    $data = json_decode(pushDecrypt($fcm->body(), $priv, $p256dh, $auth), true);
    expect($data['title'])->toBe('Bello vous suit')->and($data['count'])->toBe(2)
        ->and($data['url'])->toBe('/notifications/' . $last->id)->and($data['body'])->toContain('1 autre notification');

    // Appareil réglé sur « Masquer le texte » : seulement le nombre.
    $ff = collect($sent)->first(fn ($r) => str_contains($r->url(), 'mozilla.com'));
    $hidden = json_decode(pushDecrypt($ff->body(), $priv2, $p2, $a2), true);
    expect($hidden['title'])->toBe('MX-CONNECT')->and($hidden['body'])->toBe('2 nouvelles notifications')
        ->and(json_encode($hidden))->not->toContain('Bello')->not->toContain('Espoir');

    // Tout est lu entre-temps : rien n'est envoyé.
    $notifier->notify($awa, 'follow', 'Chantal vous suit');
    SocialNotification::where('public_account_id', $awa->id)->update(['read_at' => now()]);
    $sent = [];
    expect(app(PushService::class)->flush())->toBe(0)->and($sent)->toHaveCount(0);

    // Abonnement expiré chez le service de push (410) : supprimé.
    $notifier->notify($awa, 'follow', 'Daouda vous suit');
    $GLOBALS['push_status'] = 410;
    app(PushService::class)->flush();
    expect(PushSubscription::count())->toBe(0);
});

it('rejoue une erreur passagère puis abandonne un appareil en échec répété', function () {
    $awa = account('Awa');
    [, $p256dh, $auth] = pushBrowserKeys();
    $sub = app(PushService::class)->subscribe($awa, 'https://web.push.apple.com/QGxyz', $p256dh, $auth, null);
    $GLOBALS['push_status'] = 503;
    Http::fake(fn () => Http::response('', $GLOBALS['push_status']));

    app(NotificationService::class)->notify($awa, 'follow', 'Bello vous suit');
    app(PushService::class)->flush();
    $sub->refresh();
    expect($sub->failures)->toBe(1)->and($sub->pending_since)->not->toBeNull()->and($sub->last_error)->toBe('HTTP 503');

    for ($i = 0; $i < 9; $i++) {
        app(PushService::class)->flush();
    }
    expect(PushSubscription::count())->toBe(0);

    // Interrupteur général : plus aucun marquage ni envoi.
    config(['mxconnect.push_enabled' => false]);
    app(PushService::class)->subscribe($awa, 'https://web.push.apple.com/QGabc', $p256dh, $auth, null);
    app(NotificationService::class)->notify($awa, 'follow', 'Chantal vous suit');
    expect(PushSubscription::whereNotNull('pending_since')->count())->toBe(0)->and(PushService::clientConfig())->toBeNull();
});
