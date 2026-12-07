<?php

namespace App\Payments\CamPay;

use App\Models\Central\BillingInvoice;
use App\Models\Central\CamPayTransaction;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Partner\PartnerPayout;
use App\Models\Social\Sponsorship;
use App\Services\BillingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Paiements CamPay des ventes d'ARAILD (VERSION 2026.12.31) : facture d'abonnement d'une mutuelle, booster
 * (publication sponsorisée), versement à un partenaire. Règles :
 *  - un paiement n'est JAMAIS considéré réussi sur la foi du navigateur ou d'une notification : l'état est
 *    toujours relu auprès de CamPay (GET /api/transaction/{reference}/) et le montant/la devise/la référence
 *    externe doivent correspondre à la demande ;
 *  - l'effet (facture payée, booster payé, versement effectué) est appliqué UNE seule fois (`applied_at`, verrou) ;
 *  - XAF seulement (CamPay ne traite que le franc CFA CEMAC) ; aucune conversion.
 */
class CamPayService
{
    public const PURPOSE_FLAG = ['billing_invoice' => 'billing_enabled', 'sponsorship' => 'boosters_enabled', 'partner_payout' => 'payouts_enabled'];
    /** Au-delà, une demande restée « en attente » chez CamPay est marquée expirée (elle peut encore réussir ensuite). */
    public const EXPIRE_MINUTES = 120;

    public static function tableReady(): bool
    {
        try {
            return Schema::connection('central')->hasTable('campay_transactions');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function settings(): PaymentGatewaySetting
    {
        return (self::tableReady() ? PaymentGatewaySetting::find('campay') : null)
            ?? new PaymentGatewaySetting(['gateway' => 'campay', 'mode' => 'demo']);
    }

    /** CamPay utilisable pour cet usage (table, identifiants, interrupteur de l'usage). */
    public static function enabledFor(string $purpose): bool
    {
        if (! self::tableReady()) {
            return false;
        }
        $s = self::settings();

        return $s->exists && $s->hasCredentials() && (bool) $s->{self::PURPOSE_FLAG[$purpose] ?? 'none'};
    }

    public function client(): CamPayClient
    {
        return new CamPayClient(self::settings());
    }

    /** Numéro camerounais → « 2376XXXXXXXX » (format demandé par CamPay), sinon null. */
    public static function normalizePhone(?string $in): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $in);
        if (str_starts_with($d, '00237')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 9) {
            $d = '237' . $d;
        }

        return preg_match('/^2376\d{8}$/', $d) ? $d : null;
    }

    public static function isXaf($currency): bool
    {
        return $currency && $currency->code === 'XAF' && (int) $currency->minor_unit === 0;
    }

    /** Transaction en cours (moins de 3 min) pour ce même objet : on n'en lance pas une seconde. */
    public function recentPending(string $purpose, string $subjectId): ?CamPayTransaction
    {
        return CamPayTransaction::where('purpose', $purpose)->where('subject_id', $subjectId)->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(3))->latest('id')->first();
    }

    public function latestFor(string $purpose, string $subjectId): ?CamPayTransaction
    {
        return self::tableReady() ? CamPayTransaction::where('purpose', $purpose)->where('subject_id', $subjectId)->latest('id')->first() : null;
    }

    /** Demande d'encaissement : CamPay envoie une demande de confirmation sur le téléphone du payeur. */
    public function collect(string $purpose, string $subjectId, int $amount, string $phone, string $description, array $by): CamPayTransaction
    {
        if (! self::enabledFor($purpose)) {
            throw new CamPayException(__('Le paiement Mobile Money n’est pas activé pour cet usage.'));
        }
        if ($amount <= 0) {
            throw new CamPayException(__('Montant invalide.'));
        }
        $phone = self::normalizePhone($phone) ?? throw new CamPayException(__('Numéro Mobile Money invalide : indiquez un numéro camerounais (ex. 6 70 00 00 00).'));
        $lock = Cache::lock('campay.collect.' . $purpose . '.' . $subjectId, 15);
        if (! $lock->get()) {
            throw new CamPayException(__('Un paiement est déjà en cours pour cet élément : confirmez-le sur votre téléphone ou patientez 3 minutes.'));
        }
        try {
            if ($this->recentPending($purpose, $subjectId)) {
                throw new CamPayException(__('Un paiement est déjà en cours pour cet élément : confirmez-le sur votre téléphone ou patientez 3 minutes.'));
            }
            $tx = $this->newTransaction('collect', $purpose, $subjectId, $amount, $phone, $by);
        } finally {
            $lock->release();
        }
        try {
            $r = $this->client()->collect($amount, $phone, $description, $tx->external_reference);
        } catch (CamPayException $e) {
            $tx->update(['status' => 'failed', 'message' => mb_substr($e->getMessage(), 0, 255), 'checked_at' => now()]);
            throw $e;
        }
        $tx->update(['reference' => isset($r['reference']) ? (string) $r['reference'] : null,
            'ussd_code' => isset($r['ussd_code']) ? mb_substr((string) $r['ussd_code'], 0, 60) : null,
            'operator' => isset($r['operator']) ? mb_substr((string) $r['operator'], 0, 20) : null]);
        if (! $tx->reference) {
            $tx->update(['status' => 'failed', 'message' => 'Réponse CamPay sans référence']);
            throw new CamPayException(__('CamPay a refusé l’opération.'));
        }

        return $tx;
    }

    /** Versement (sortie d'argent du compte CamPay d'ARAILD vers un numéro Mobile Money). */
    public function withdraw(string $purpose, string $subjectId, int $amount, string $phone, string $description, array $by): CamPayTransaction
    {
        if (! self::enabledFor($purpose)) {
            throw new CamPayException(__('Les versements Mobile Money ne sont pas activés.'));
        }
        $phone = self::normalizePhone($phone) ?? throw new CamPayException(__('Numéro Mobile Money invalide.'));
        $tx = $this->newTransaction('withdraw', $purpose, $subjectId, $amount, $phone, $by);
        try {
            $r = $this->client()->withdraw($amount, $phone, $description, $tx->external_reference);
        } catch (CamPayException $e) {
            $tx->update(['status' => 'failed', 'message' => mb_substr($e->getMessage(), 0, 255), 'checked_at' => now()]);
            throw $e;
        }
        $tx->update(['reference' => isset($r['reference']) ? (string) $r['reference'] : null]);
        if (! $tx->reference) {
            $tx->update(['status' => 'failed', 'message' => 'Réponse CamPay sans référence']);
            throw new CamPayException(__('CamPay a refusé l’opération.'));
        }

        return $tx;
    }

    private function newTransaction(string $dir, string $purpose, string $subjectId, int $amount, string $phone, array $by): CamPayTransaction
    {
        return CamPayTransaction::create([
            'external_reference' => 'MXC-' . Str::upper(Str::random(20)), 'direction' => $dir, 'purpose' => $purpose,
            'subject_id' => $subjectId, 'amount_minor' => $amount, 'currency' => 'XAF', 'phone' => $phone,
            'mode' => self::settings()->mode === 'live' ? 'live' : 'demo', 'status' => 'pending',
            'initiated_kind' => $by['kind'] ?? 'network', 'initiated_id' => isset($by['id']) ? (string) $by['id'] : null,
            'initiated_name' => isset($by['name']) ? mb_substr((string) $by['name'], 0, 160) : null,
        ]);
    }

    /**
     * Relit l'état chez CamPay et applique l'effet si le paiement est réussi ET conforme. Sans danger si appelé
     * plusieurs fois (navigateur, notification, tâche planifiée).
     */
    public function refresh(CamPayTransaction $tx): CamPayTransaction
    {
        if (! $tx->reference || ($tx->status === 'successful' && $tx->applied_at) || $tx->status === 'failed') {
            return $tx;
        }
        try {
            $r = $this->client()->transaction($tx->reference);
        } catch (CamPayException $e) {
            $tx->update(['checked_at' => now()]);

            return $tx;
        }
        $status = strtoupper((string) ($r['status'] ?? ''));
        $common = ['checked_at' => now(), 'campay_code' => isset($r['code']) ? mb_substr((string) $r['code'], 0, 60) : $tx->campay_code,
            'operator_reference' => isset($r['operator_reference']) ? mb_substr((string) $r['operator_reference'], 0, 80) : $tx->operator_reference,
            'operator' => isset($r['operator']) ? mb_substr((string) $r['operator'], 0, 20) : $tx->operator];

        if ($status === 'SUCCESSFUL') {
            $ok = (int) round((float) ($r['amount'] ?? -1)) === (int) $tx->amount_minor
                && strtoupper((string) ($r['currency'] ?? 'XAF')) === 'XAF'
                && (! isset($r['external_reference']) || (string) $r['external_reference'] === $tx->external_reference);
            if (! $ok) {
                // Montant ou référence différents : rien n'est appliqué, l'équipe vérifie.
                $tx->update($common + ['status' => 'failed', 'message' => 'Réponse CamPay non conforme (montant, devise ou référence) : à vérifier']);
                report(new \RuntimeException('CamPay : transaction non conforme ' . $tx->external_reference));

                return $tx->fresh();
            }
            $tx->update($common + ['status' => 'successful', 'message' => null]);
            $this->apply($tx->fresh());
        } elseif ($status === 'FAILED') {
            $tx->update($common + ['status' => 'failed', 'message' => isset($r['reason']) ? mb_substr((string) $r['reason'], 0, 255) : null]);
            $this->afterFailure($tx->fresh());
        } else {
            $expired = $tx->created_at && $tx->created_at->lt(now()->subMinutes(self::EXPIRE_MINUTES));
            $tx->update($common + ($expired ? ['status' => 'expired'] : []));
        }

        return $tx->fresh();
    }

    /** Effet métier, une seule fois, sous verrou. */
    public function apply(CamPayTransaction $tx): void
    {
        DB::connection('central')->transaction(function () use ($tx) {
            $t = CamPayTransaction::whereKey($tx->id)->lockForUpdate()->first();
            if (! $t || $t->status !== 'successful' || $t->applied_at) {
                return;
            }
            $note = null;
            switch ($t->purpose) {
                case 'billing_invoice':
                    $inv = BillingInvoice::whereKey((int) $t->subject_id)->lockForUpdate()->first();
                    if ($inv && in_array($inv->status, ['issued', 'overdue'], true)) {
                        app(BillingService::class)->markPaid($inv);
                    } else {
                        $note = 'Facture déjà réglée ou annulée : paiement en double à rembourser';
                    }
                    break;
                case 'sponsorship':
                    $sp = Sponsorship::whereKey((int) $t->subject_id)->lockForUpdate()->first();
                    if ($sp && $sp->status === 'pending_payment') {
                        $sp->update(['payment_reference' => mb_substr('CamPay ' . ($t->campay_code ?: $t->reference), 0, 120)]);
                        Cache::forget('social:sponsor:active');
                        if ($owner = $sp->advertiser?->public_account_id) {
                            app(\App\Services\Social\NotificationService::class)->notify($owner, 'sponsor',
                                \App\Support\Msg::of('Paiement reçu pour la campagne :ref', ['ref' => 'SP-' . $sp->id]),
                                \App\Support\Msg::of('L’administration du réseau vérifie la publication puis active la campagne.'), '/annonceur');
                        }
                    } else {
                        $note = 'Campagne plus en attente de paiement : paiement à rembourser';
                    }
                    break;
                case 'partner_payout':
                    PartnerPayout::whereKey((int) $t->subject_id)->where('status', 'processing')->update(['status' => 'paid', 'updated_at' => now()]);
                    break;
            }
            $t->update(['applied_at' => now(), 'message' => $note]);
        });
    }

    private function afterFailure(CamPayTransaction $tx): void
    {
        if ($tx->purpose === 'partner_payout') {
            PartnerPayout::whereKey((int) $tx->subject_id)->where('status', 'processing')->update(['status' => 'failed', 'updated_at' => now()]);
        }
    }

    /** Notification de CamPay : seule la référence sert ; l'état est relu auprès de CamPay. */
    public function notification(array $params): void
    {
        $ref = (string) ($params['reference'] ?? '');
        $ext = (string) ($params['external_reference'] ?? '');
        $tx = null;
        if ($ref !== '' && strlen($ref) <= 80) {
            $tx = CamPayTransaction::where('reference', $ref)->first();
        }
        if (! $tx && $ext !== '' && str_starts_with($ext, 'MXC-') && strlen($ext) <= 40) {
            $tx = CamPayTransaction::where('external_reference', $ext)->first();
        }
        if ($tx) {
            $this->refresh($tx);
        }
    }

    /** Tâche planifiée : relit les transactions en attente (ou expirées depuis moins de 48 h). */
    public function syncPending(int $limit = 50): int
    {
        if (! self::tableReady() || ! self::settings()->hasCredentials()) {
            return 0;
        }
        $n = 0;
        CamPayTransaction::whereNotNull('reference')
            ->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($q) => $q->where('status', 'expired')->where('created_at', '>=', now()->subHours(48))))
            ->where('created_at', '<=', now()->subMinute())
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subMinutes(2)))
            ->orderBy('id')->limit($limit)->get()
            ->each(function ($tx) use (&$n) {
                $this->refresh($tx);
                $n++;
            });

        return $n;
    }
}
