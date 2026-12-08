<?php

namespace App\Services\Social;

use App\Models\Social\SocialSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Web Push (lot N1) sans bibliothèque externe, avec les seules fonctions OpenSSL de PHP :
 *  - identification du serveur VAPID (RFC 8292) : jeton JWT ES256 signé par la clé du serveur ;
 *  - chiffrement du message de bout en bout (RFC 8291, « aes128gcm », RFC 8188) : le service de push
 *    du navigateur (Google, Mozilla, Apple, Microsoft) transporte un contenu qu'il ne peut pas lire.
 * Les clés VAPID sont créées à la première utilisation et gardées dans social_settings (clé privée
 * chiffrée avec APP_KEY). Si APP_KEY change, de nouvelles clés sont créées et les appareils se
 * réabonnent d'eux-mêmes à la visite suivante.
 */
class WebPush
{
    /** Services de push des navigateurs : seules adresses auxquelles le serveur accepte d'envoyer (anti-SSRF). */
    public const HOSTS = ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];

    private const SETTING = 'push_vapid';
    private const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    private static ?array $keys = null;

    public static function supported(): bool
    {
        return function_exists('openssl_pkey_new') && function_exists('openssl_pkey_derive') && defined('OPENSSL_KEYTYPE_EC')
            && in_array('aes-128-gcm', array_map('strtolower', openssl_get_cipher_methods()), true);
    }

    /** Clé publique du serveur (base64url, 65 octets non compressés) à donner au navigateur. */
    public static function publicKey(): string
    {
        return self::keys()['public'];
    }

    /** Empreinte courte de la clé serveur : un abonnement pris avec une autre clé n'est plus valable. */
    public static function keyId(): string
    {
        return substr(hash('sha256', self::publicKey()), 0, 16);
    }

    public static function allowedEndpoint(string $endpoint): bool
    {
        $p = parse_url($endpoint);
        if (($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['port']) && $p['port'] !== 443) {
            return false;
        }
        $host = strtolower($p['host']);
        foreach (self::HOSTS as $h) {
            if ($host === $h || str_ends_with($host, '.' . $h)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Envoie un message chiffré. Renvoie le code HTTP du service de push (0 = pas de réponse).
     * 201/200/202 = accepté ; 404/410 = abonnement expiré (à supprimer).
     */
    public function send(string $endpoint, string $p256dh, string $auth, string $payload, int $ttl = 86400, string $urgency = 'normal'): int
    {
        if (! self::allowedEndpoint($endpoint)) {
            return 0;
        }
        $body = $this->encrypt($payload, $p256dh, $auth);
        $p = parse_url($endpoint);
        $jwt = $this->jwt($p['scheme'] . '://' . $p['host']);
        $r = Http::withHeaders([
            'Authorization' => 'vapid t=' . $jwt . ', k=' . self::publicKey(),
            'Content-Encoding' => 'aes128gcm',
            'TTL' => (string) $ttl,
            'Urgency' => $urgency,
        ])->connectTimeout(3)->timeout(5)->withBody($body, 'application/octet-stream')->post($endpoint);

        return $r->status();
    }

    /** Chiffrement RFC 8291 (un seul enregistrement, sans remplissage). */
    public function encrypt(string $payload, string $p256dh, string $auth, ?\OpenSSLAsymmetricKey $ephemeral = null, ?string $salt = null): string
    {
        $uaPublic = self::b64d($p256dh);
        $authSecret = self::b64d($auth);
        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) < 16) {
            throw new \InvalidArgumentException('Clés de l’abonnement invalides.');
        }
        $ephemeral ??= openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $asPublic = self::rawPublic($ephemeral);
        $peer = openssl_pkey_get_public(self::pemFromRaw($uaPublic));
        $ecdh = openssl_pkey_derive($peer, $ephemeral, 32);
        if ($ecdh === false || strlen($ecdh) !== 32) {
            throw new \RuntimeException('Échange de clés impossible.');
        }
        $ikm = hash_hkdf('sha256', $ecdh, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $salt ??= random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
    }

    /** Jeton VAPID : ES256, valable 12 h, « sub » = adresse du site. */
    public function jwt(string $audience): string
    {
        $head = self::b64e(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64e(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => self::subject()], JSON_UNESCAPED_SLASHES));
        $der = '';
        openssl_sign($head . '.' . $claims, $der, self::keys()['private'], OPENSSL_ALGO_SHA256);

        return $head . '.' . $claims . '.' . self::b64e(self::derToRaw($der));
    }

    private static function subject(): string
    {
        $url = (string) config('app.url');

        return str_starts_with($url, 'https://') ? rtrim($url, '/') : 'mailto:' . (config('mail.from.address') ?: 'no-reply@araild.com');
    }

    /** @return array{public: string, private: \OpenSSLAsymmetricKey} */
    private static function keys(): array
    {
        if (self::$keys) {
            return self::$keys;
        }
        for ($i = 0; $i < 2; $i++) {
            $row = SocialSetting::query()->find(self::SETTING);
            if (! $row) {
                $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
                openssl_pkey_export($k, $pem);
                SocialSetting::query()->insertOrIgnore(['key' => self::SETTING,
                    'value' => Crypt::encryptString(json_encode(['public' => self::b64e(self::rawPublic($k)), 'pem' => $pem])),
                    'created_at' => now(), 'updated_at' => now()]);
                continue;   // relire : une autre requête a peut-être créé les clés au même moment
            }
            try {
                $d = json_decode(Crypt::decryptString((string) $row->value), true, 4, JSON_THROW_ON_ERROR);
                $private = openssl_pkey_get_private($d['pem']);
                if ($private && ! empty($d['public'])) {
                    return self::$keys = ['public' => $d['public'], 'private' => $private];
                }
            } catch (\Throwable) {
            }
            // Clés illisibles (APP_KEY changée) : on les remplace ; les anciens abonnements sont abandonnés.
            SocialSetting::query()->whereKey(self::SETTING)->delete();
        }
        throw new \RuntimeException('Clés VAPID indisponibles.');
    }

    /** Pour les tests. */
    public static function forgetKeys(): void
    {
        self::$keys = null;
    }

    public static function rawPublic(\OpenSSLAsymmetricKey $key): string
    {
        $d = openssl_pkey_get_details($key)['ec'];

        return "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT);
    }

    public static function pemFromRaw(string $raw): string
    {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::P256_SPKI_PREFIX) . $raw), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /** Signature ECDSA DER (SEQUENCE de deux INTEGER) → r‖s de 32 octets chacun (format JWS). */
    public static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $pos += 2 + $len;
            $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        }

        return $out;
    }

    public static function b64e(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function b64d(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }
}
