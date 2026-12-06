<?php

namespace App\Services\Tenant;

use App\Models\Tenant\CaseMessage;
use App\Models\Tenant\CaseThread;
use App\Models\Tenant\ProviderInvoice;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use App\Support\Msg;
use App\Support\ProviderNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie par dossier et réclamation sur facture (écosystème, phase 3, lot P1 — 2026-12-10).
 *
 * Un fil est rattaché à un dossier de la mutuelle (aujourd'hui : une facture ou un bordereau d'un
 * établissement). Deux sortes :
 *  - « message » : question ou échange libre ; la mutuelle répond, puis clôt le fil ;
 *  - « réclamation » (dispute) : motif, montant contesté facultatif ; une seule réclamation EN COURS par
 *    facture ; la mutuelle l'ACCEPTE ou la REFUSE (motif obligatoire), jamais l'établissement ;
 *    l'établissement peut la retirer. Une décision n'entraîne AUCUN mouvement automatique : si une ligne
 *    doit être revue ou payée, la mutuelle le fait avec les outils habituels de la facture.
 * L'établissement ne voit que les fils de SES factures. Les avis envoyés à l'établissement ne contiennent
 * jamais le texte des messages (pas de risque de donnée médicale) : seulement la référence de la facture.
 */
class CaseThreadService
{
    public const MAX_BODY = 4000;

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('case_threads') && Schema::hasTable('case_messages');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Ouverture d'un fil par l'établissement, sur une de ses factures. */
    public function open(int $providerId, ProviderInvoice $invoice, string $kind, ?string $category, ?int $disputedMinor, string $body, User $user): CaseThread
    {
        abort_unless((int) $invoice->provider_id === $providerId, 404);
        $body = $this->clean($body);
        if ($kind === 'dispute') {
            if (! array_key_exists((string) $category, CaseThread::CATEGORIES)) {
                throw new AccountingRefusal(__('Choisissez le motif de la réclamation.'));
            }
            if ($disputedMinor !== null && ($disputedMinor <= 0 || $disputedMinor > max((int) $invoice->billed_minor, (int) $invoice->amount_minor))) {
                throw new AccountingRefusal(__('Le montant contesté doit être positif et ne pas dépasser le montant de la facture.'));
            }
        }

        return DB::transaction(function () use ($providerId, $invoice, $kind, $category, $disputedMinor, $body, $user) {
            ProviderInvoice::whereKey($invoice->id)->lockForUpdate()->first();
            if ($kind === 'dispute' && CaseThread::where('subject_type', 'invoice')->where('subject_id', $invoice->id)
                ->where('kind', 'dispute')->whereIn('status', CaseThread::ACTIVE)->exists()) {
                throw new AccountingRefusal(__('Une réclamation est déjà en cours sur cette facture : complétez-la plutôt que d’en ouvrir une autre.'));
            }
            $t = CaseThread::create([
                'care_provider_id' => $providerId, 'subject_type' => 'invoice', 'subject_id' => $invoice->id,
                'kind' => $kind === 'dispute' ? 'dispute' : 'message',
                'category' => $kind === 'dispute' ? $category : null,
                'disputed_minor' => $kind === 'dispute' ? $disputedMinor : null,
                'subject' => mb_substr(($kind === 'dispute' ? 'Réclamation' : 'Message') . ' · ' . $invoice->label(), 0, 160),
                'status' => 'open', 'opened_by' => $user->id, 'last_message_at' => now(),
                'provider_unread' => false, 'mutual_unread' => true,
            ]);
            $t->update(['reference' => 'FIL-' . now()->format('Y') . '-' . str_pad((string) $t->id, 5, '0', STR_PAD_LEFT)]);
            $this->add($t, 'provider', $user, $body);

            return $t->fresh();
        });
    }

    /** Message d'un côté ou de l'autre ; le fil doit être en cours. */
    public function reply(CaseThread $t, string $side, User $user, string $body): CaseMessage
    {
        $body = $this->clean($body);

        return DB::transaction(function () use ($t, $side, $user, $body) {
            $fresh = CaseThread::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if (! $fresh->isActive()) {
                throw new AccountingRefusal(__('Ce fil est clos : ouvrez-en un nouveau si besoin.'));
            }
            $m = $this->add($fresh, $side, $user, $body);
            $fresh->update($side === 'mutual'
                ? ['status' => 'answered', 'provider_unread' => true, 'mutual_unread' => false, 'last_message_at' => now()]
                : ['status' => 'open', 'provider_unread' => false, 'mutual_unread' => true, 'last_message_at' => now()]);
            if ($side === 'mutual') {
                $this->notify($fresh, 'case_reply', Msg::of('Réponse de la mutuelle : :ref (facture :invoice)', ['ref' => $fresh->label(), 'invoice' => $this->invoiceLabel($fresh)]));
            }

            return $m;
        });
    }

    /** Décision de la MUTUELLE sur une réclamation. */
    public function decide(CaseThread $t, bool $accept, User $user, ?string $note): CaseThread
    {
        $note = trim((string) $note);
        if (! $accept && mb_strlen($note) < 5) {
            throw new AccountingRefusal(__('Indiquez le motif du refus (5 caractères au moins).'));
        }

        return DB::transaction(function () use ($t, $accept, $user, $note) {
            $fresh = CaseThread::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if (! $fresh->isDispute() || ! $fresh->isActive()) {
                throw new AccountingRefusal(__('Cette réclamation n’est plus en cours.'));
            }
            $fresh->update(['status' => $accept ? 'accepted' : 'rejected', 'decision_note' => $note ?: null,
                'decided_by' => $user->id, 'decided_at' => now(), 'provider_unread' => true, 'mutual_unread' => false, 'last_message_at' => now()]);
            // Messages « système » : phrase fixe (traduite à l'affichage) ; le motif reste dans decision_note.
            $this->add($fresh, 'system', $user, $accept ? 'Réclamation acceptée.' : 'Réclamation refusée.');
            $this->notify($fresh, $accept ? 'case_accepted' : 'case_rejected', $accept
                ? Msg::of('Réclamation :ref acceptée (facture :invoice)', ['ref' => $fresh->label(), 'invoice' => $this->invoiceLabel($fresh)])
                : Msg::of('Réclamation :ref refusée (facture :invoice)', ['ref' => $fresh->label(), 'invoice' => $this->invoiceLabel($fresh)]));

            return $fresh;
        });
    }

    /** Retrait d'une réclamation par l'établissement. */
    public function withdraw(CaseThread $t, User $user): CaseThread
    {
        return DB::transaction(function () use ($t, $user) {
            $fresh = CaseThread::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if (! $fresh->isDispute() || ! $fresh->isActive()) {
                throw new AccountingRefusal(__('Cette réclamation n’est plus en cours.'));
            }
            $fresh->update(['status' => 'withdrawn', 'mutual_unread' => true, 'last_message_at' => now()]);
            $this->add($fresh, 'system', $user, 'Réclamation retirée par l’établissement.');

            return $fresh;
        });
    }

    /** Clôture d'un fil « message » par la mutuelle. */
    public function close(CaseThread $t, User $user): CaseThread
    {
        return DB::transaction(function () use ($t, $user) {
            $fresh = CaseThread::whereKey($t->id)->lockForUpdate()->firstOrFail();
            if ($fresh->isDispute()) {
                throw new AccountingRefusal(__('Une réclamation se termine par une décision : acceptez-la ou refusez-la.'));
            }
            if (! $fresh->isActive()) {
                throw new AccountingRefusal(__('Ce fil est déjà clos.'));
            }
            $fresh->update(['status' => 'closed', 'mutual_unread' => false, 'provider_unread' => true, 'last_message_at' => now()]);
            $this->add($fresh, 'system', $user, 'Fil clos par la mutuelle.');

            return $fresh;
        });
    }

    public function markRead(CaseThread $t, string $side): void
    {
        $col = $side === 'mutual' ? 'mutual_unread' : 'provider_unread';
        if ($t->{$col}) {
            $t->forceFill([$col => false])->save();
        }
    }

    public static function unreadForMutual(): int
    {
        return self::ready() ? CaseThread::where('mutual_unread', true)->count() : 0;
    }

    public static function unreadForProvider(int $providerId): int
    {
        return self::ready() ? CaseThread::where('care_provider_id', $providerId)->where('provider_unread', true)->count() : 0;
    }

    private function add(CaseThread $t, string $side, User $user, string $body): CaseMessage
    {
        return CaseMessage::create(['case_thread_id' => $t->id, 'side' => $side, 'user_id' => $user->id,
            'author_name' => mb_substr((string) $user->name, 0, 160), 'body' => $body, 'created_at' => now()]);
    }

    private function clean(string $body): string
    {
        $body = trim(str_replace("\r\n", "\n", $body));
        if (mb_strlen($body) < 3) {
            throw new AccountingRefusal(__('Écrivez votre message (3 caractères au moins).'));
        }

        return mb_substr($body, 0, self::MAX_BODY);
    }

    private function invoiceLabel(CaseThread $t): string
    {
        return ProviderInvoice::find($t->subject_id)?->label() ?? '#' . $t->subject_id;
    }

    /** Avis à l'établissement : référence seulement, jamais le texte du message. */
    private function notify(CaseThread $t, string $kind, array $title): void
    {
        ProviderNotifier::notify((int) $t->care_provider_id, $kind, $title, null, 'cases', 'invoices.view');
    }
}
