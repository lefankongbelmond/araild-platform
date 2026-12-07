<?php

namespace App\Payments\CamPay;

use App\Models\Central\PaymentGatewaySetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Client HTTP de l'API CamPay, d'après le SDK officiel (pypi « campay » 1.2.0, auteur CamPay) :
 *   POST /api/token/            {username, password}                         → {token}
 *   POST /api/collect/          {amount, currency, from, description, external_reference} → {reference, ussd_code, operator}
 *   POST /api/withdraw/         {amount, currency, to, description, external_reference}   → {reference}
 *   GET  /api/transaction/{ref}/ → {reference, external_reference, status PENDING|SUCCESSFUL|FAILED, amount, currency, operator, code, operator_reference}
 *   GET  /api/balance/          → {total_balance, mtn_balance, orange_balance, currency}
 * En-tête « Authorization: Token <jeton> ». Hôtes : demo.campay.net (démo) / www.campay.net (production).
 */
class CamPayClient
{
    public const HOSTS = ['demo' => 'https://demo.campay.net', 'live' => 'https://www.campay.net'];

    public function __construct(private PaymentGatewaySetting $settings) {}

    public function mode(): string
    {
        return $this->settings->mode === 'live' ? 'live' : 'demo';
    }

    private function http(): PendingRequest
    {
        // Copie locale seulement : faux serveur CamPay pour les essais navigateur (jamais en production).
        $base = app()->environment('local') && filled($t = config('mxconnect.campay_test_base_url')) ? $t : self::HOSTS[$this->mode()];

        return Http::baseUrl($base)->acceptJson()->asJson()->timeout(30)->connectTimeout(10);
    }

    /** Jeton d'accès, gardé 50 min (clé = mode + empreinte de l'identifiant, jamais le secret). */
    public function token(bool $fresh = false): string
    {
        if (! $this->settings->hasCredentials()) {
            throw new CamPayException(__('CamPay n’est pas configuré (identifiants manquants).'));
        }
        $key = 'campay.token.' . $this->mode() . '.' . substr(hash('sha256', (string) $this->settings->app_username), 0, 16);
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 50 * 60, function () {
            try {
                $r = $this->http()->post('/api/token/', ['username' => $this->settings->app_username, 'password' => $this->settings->app_password]);
            } catch (\Throwable $e) {
                report($e);
                throw new CamPayException(__('CamPay est injoignable pour le moment. Réessayez dans quelques minutes.'));
            }
            if (! $r->successful() || ! is_string($r->json('token'))) {
                throw new CamPayException(__('CamPay a refusé les identifiants de l’application (vérifiez le nom d’utilisateur, le mot de passe et le mode).'));
            }

            return $r->json('token');
        });
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $send = function (bool $fresh) use ($method, $path, $body) {
            $req = $this->http()->withHeaders(['Authorization' => 'Token ' . $this->token($fresh)]);

            return $method === 'GET' ? $req->get($path) : $req->post($path, $body ?? []);
        };
        try {
            $r = $send(false);
            if ($r->status() === 401) {
                $r = $send(true);   // jeton expiré : un seul nouvel essai
            }
        } catch (CamPayException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            throw new CamPayException(__('CamPay est injoignable pour le moment. Réessayez dans quelques minutes.'));
        }
        $json = $r->json();
        if (! $r->successful() || ! is_array($json)) {
            $msg = is_array($json) ? (string) ($json['message'] ?? $json['detail'] ?? '') : '';
            throw new CamPayException($msg !== '' ? __('CamPay : :message', ['message' => mb_substr($msg, 0, 180)]) : __('CamPay a refusé l’opération.'));
        }

        return $json;
    }

    public function collect(int $amount, string $phone, string $description, string $externalReference): array
    {
        return $this->call('POST', '/api/collect/', ['amount' => (string) $amount, 'currency' => 'XAF', 'from' => $phone,
            'description' => mb_substr($description, 0, 100), 'external_reference' => $externalReference]);
    }

    public function withdraw(int $amount, string $phone, string $description, string $externalReference): array
    {
        return $this->call('POST', '/api/withdraw/', ['amount' => (string) $amount, 'currency' => 'XAF', 'to' => $phone,
            'description' => mb_substr($description, 0, 100), 'external_reference' => $externalReference]);
    }

    public function transaction(string $reference): array
    {
        return $this->call('GET', '/api/transaction/' . rawurlencode($reference) . '/');
    }

    public function balance(): array
    {
        return $this->call('GET', '/api/balance/');
    }
}
