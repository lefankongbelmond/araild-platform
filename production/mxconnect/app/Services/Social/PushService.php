<?php

namespace App\Services\Social;

use App\Models\Central\PublicAccount;
use App\Models\Social\PushSubscription;
use App\Models\Social\SocialNotification;
use App\Support\DeviceLabel;
use App\Support\Locales;

/**
 * Notifications « push » du réseau social (lot N1).
 *
 * Fonctionnement : NotificationService::notify() marque les appareils du destinataire « à prévenir »
 * (pending_since). Les envois partent à la fin de la requête (après la réponse quand PHP le permet)
 * dans une limite de temps, sinon par la tâche planifiée social:push. Chaque appareil reçoit UN message
 * qui résume la dernière notification non lue et le nombre de non lues (pastille de l'icône) : plusieurs
 * notifications rapprochées ne font donc qu'un seul envoi. Le contenu est déjà celui de la cloche
 * (jamais de donnée médicale) ; l'appareil peut choisir de ne montrer que « Nouvelle notification ».
 */
class PushService
{
    public const MAX_DEVICES = 10;          // appareils par compte
    private static ?int $flushRegistered = null;   // application pour laquelle l'envoi de fin de requête est prévu

    public function __construct(private WebPush $push) {}

    public static function enabled(): bool
    {
        return (bool) config('mxconnect.push_enabled', true) && WebPush::supported();
    }

    /** Réglages donnés au script du navigateur (clé publique du serveur, adresses) ; null si indisponible. */
    public static function clientConfig(): ?array
    {
        if (! self::enabled()) {
            return null;
        }
        try {
            return ['key' => WebPush::publicKey(), 'subscribe' => route('social.push.subscribe', [], false), 'unsubscribe' => route('social.push.unsubscribe', [], false)];
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Enregistre (ou rattache à ce compte) l'abonnement d'un navigateur. */
    public function subscribe(PublicAccount $account, string $endpoint, string $p256dh, string $auth, ?string $userAgent): PushSubscription
    {
        $hash = hash('sha256', $endpoint);
        $sub = PushSubscription::query()->updateOrCreate(['endpoint_hash' => $hash], [
            'public_account_id' => $account->id, 'endpoint' => $endpoint, 'p256dh' => $p256dh, 'auth' => $auth,
            'vapid_key' => WebPush::keyId(), 'device' => DeviceLabel::label($userAgent) ?: null,
            'failures' => 0, 'last_error' => null,
        ]);
        // Au-delà du maximum : les appareils les plus anciens sont retirés.
        $ids = PushSubscription::where('public_account_id', $account->id)->orderByDesc('updated_at')->orderByDesc('id')->pluck('id');
        if ($ids->count() > self::MAX_DEVICES) {
            PushSubscription::whereIn('id', $ids->slice(self::MAX_DEVICES)->all())->delete();
        }

        return $sub;
    }

    public function unsubscribe(PublicAccount $account, string $endpoint): bool
    {
        return (bool) PushSubscription::where('public_account_id', $account->id)->where('endpoint_hash', hash('sha256', $endpoint))->delete();
    }

    /** Appelé par NotificationService : prévenir les appareils de ce compte. */
    public function mark(int $accountId): void
    {
        if (! self::enabled()) {
            return;
        }
        try {
            $n = PushSubscription::where('public_account_id', $accountId)->whereNull('pending_since')->update(['pending_since' => now()]);
        } catch (\Throwable $e) {
            report($e);   // table absente avant la migration, etc. : la notification in-app reste créée

            return;
        }
        if ($n && self::$flushRegistered !== spl_object_id(app())) {
            self::$flushRegistered = spl_object_id(app());
            app()->terminating(function () {
                self::$flushRegistered = null;   // la réponse est déjà partie (Symfony ferme la connexion si PHP le permet)
                try {
                    app(self::class)->flush(20, 8);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }
    }

    /**
     * Envoie les messages en attente. Renvoie le nombre d'appareils prévenus.
     * Chaque appareil est « réservé » par une mise à jour atomique : jamais deux envois du même message.
     */
    public function flush(int $limit = 300, int $seconds = 50): int
    {
        if (! self::enabled()) {
            return 0;
        }
        $start = microtime(true);
        $sent = 0;
        $keyId = WebPush::keyId();
        $payloads = [];
        $subs = PushSubscription::whereNotNull('pending_since')->orderBy('pending_since')->limit($limit)->get();
        foreach ($subs as $s) {
            if (microtime(true) - $start > $seconds) {
                break;
            }
            $claimed = PushSubscription::whereKey($s->id)->where('pending_since', $s->getRawOriginal('pending_since'))->update(['pending_since' => null]);
            if (! $claimed) {
                continue;
            }
            if ($s->vapid_key !== $keyId) {
                $s->delete();   // pris avec une ancienne clé serveur : l'appareil se réabonnera
                continue;
            }
            $key = $s->public_account_id . ':' . (int) $s->show_preview;
            $payloads[$key] ??= $this->payloadFor($s->public_account_id, $s->show_preview);
            if ($payloads[$key] === null) {
                continue;   // tout a été lu entre-temps
            }
            $sent += $this->deliver($s, $payloads[$key]) ? 1 : 0;
        }

        return $sent;
    }

    /** Message d'essai envoyé tout de suite aux appareils du compte. @return array{sent: int, failed: int} */
    public function test(PublicAccount $account): array
    {
        $locale = NotificationService::localeOf($account);
        $payload = $this->encode([
            'title' => 'MX-CONNECT',
            'body' => __('Les notifications fonctionnent sur cet appareil.', [], $locale),
            'url' => '/compte/parametres#appareils', 'tag' => 'mx-test',
            'count' => $this->unread($account->id), 'lang' => $locale, 'dir' => Locales::SUPPORTED[$locale]['dir'] ?? 'ltr',
        ]);
        $r = ['sent' => 0, 'failed' => 0];
        foreach (PushSubscription::where('public_account_id', $account->id)->where('vapid_key', WebPush::keyId())->get() as $s) {
            $this->deliver($s, $payload) ? $r['sent']++ : $r['failed']++;
        }

        return $r;
    }

    /** Contenu JSON envoyé à l'appareil, dans la langue du compte ; null s'il n'y a plus rien de non lu. */
    public function payloadFor(int $accountId, bool $preview = true): ?string
    {
        $account = PublicAccount::find($accountId);
        if (! $account || $account->suspended_at) {
            return null;
        }
        $count = $this->unread($accountId);
        if ($count === 0) {
            return null;
        }
        $last = SocialNotification::where('public_account_id', $accountId)->whereNull('read_at')->orderByDesc('id')->first();
        $locale = NotificationService::localeOf($account);
        $data = ['tag' => 'mx-notif', 'count' => $count, 'lang' => $locale, 'dir' => Locales::SUPPORTED[$locale]['dir'] ?? 'ltr',
            'url' => '/notifications/' . $last->id];
        if ($preview) {
            $data['title'] = $last->title;
            $data['body'] = (string) $last->body;
            if ($count > 1) {
                $data['body'] = trim($data['body'] . "\n" . trans_choice('(+ :count autre notification)|(+ :count autres notifications)', $count - 1, ['count' => $count - 1], $locale));
            }
        } else {
            $data['title'] = 'MX-CONNECT';
            $data['body'] = trans_choice(':count nouvelle notification|:count nouvelles notifications', $count, ['count' => $count], $locale);
            $data['url'] = '/notifications';
        }

        return $this->encode($data);
    }

    private function deliver(PushSubscription $s, string $payload): bool
    {
        try {
            $status = $this->push->send($s->endpoint, $s->p256dh, $s->auth, $payload);
        } catch (\Throwable $e) {
            $status = 0;
            $error = mb_substr($e->getMessage(), 0, 180);
        }
        if (in_array($status, [200, 201, 202], true)) {
            PushSubscription::whereKey($s->id)->update(['last_sent_at' => now(), 'failures' => 0, 'last_error' => null]);

            return true;
        }
        if (in_array($status, [404, 410], true)) {
            $s->delete();   // abonnement expiré ou retiré dans le navigateur

            return false;
        }
        $failures = $s->failures + 1;
        if ($failures >= 10 || in_array($status, [400, 401, 403, 413], true) && $failures >= 3) {
            $s->delete();

            return false;
        }
        // Requête directe : le modèle garde l'ancienne valeur de pending_since (réservée entre-temps en base).
        PushSubscription::whereKey($s->id)->update([
            'failures' => $failures, 'last_error' => mb_substr($error ?? ('HTTP ' . $status), 0, 180),
            // Erreur passagère (réseau, 429, 5xx) : nouvel essai au prochain passage.
            'pending_since' => ($status === 0 || $status === 429 || $status >= 500) ? now() : null,
        ]);

        return false;
    }

    private function unread(int $accountId): int
    {
        return SocialNotification::where('public_account_id', $accountId)->whereNull('read_at')->count();
    }

    private function encode(array $data): string
    {
        $data['title'] = mb_substr((string) $data['title'], 0, 120);
        $data['body'] = mb_substr((string) ($data['body'] ?? ''), 0, 300);

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
