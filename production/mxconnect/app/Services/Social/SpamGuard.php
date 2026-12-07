<?php

namespace App\Services\Social;

use App\Models\Central\PublicAccount;
use App\Models\Social\Comment;
use App\Models\Social\Post;
use App\Models\Social\SocialSetting;
use App\Support\SocialText;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Anti-spam du réseau social (écosystème, phase 5, lot C3b — 2026-12-26).
 *
 * Trois règles, réglables par l'équipe MX-CONNECT (Réseau social → Réglages), 0 = règle désactivée :
 *  - publications par compte sur 24 heures glissantes (publications, partages, publications dans un
 *    groupe ou au nom d'une page du membre) ;
 *  - commentaires par compte sur une heure glissante ;
 *  - compte créé depuis moins de N jours : une publication qui contient un lien est RETENUE
 *    (statut « held », invisible) jusqu'à la décision d'un modérateur ; un commentaire avec lien est refusé.
 * Ne s'applique qu'aux membres (jamais au personnel des mutuelles qui publie depuis le back-office).
 */
class SpamGuard
{
    public const DEFAULTS = ['spam_posts_per_day' => 20, 'spam_comments_per_hour' => 60, 'spam_link_hold_days' => 3];
    public const MAX = ['spam_posts_per_day' => 500, 'spam_comments_per_hour' => 1000, 'spam_link_hold_days' => 90];

    public static function setting(string $key): int
    {
        $v = SocialSetting::get($key);

        return $v === null || $v === '' ? self::DEFAULTS[$key] : max(0, (int) $v);
    }

    /** Refuse une nouvelle publication si le quota de 24 h est atteint. */
    public static function assertCanPost(PublicAccount $a): void
    {
        $limit = self::setting('spam_posts_per_day');
        if ($limit <= 0) {
            return;
        }
        $n = Post::withTrashed()->where('created_at', '>=', now()->subDay())
            ->where(fn ($q) => $q->where('public_account_id', $a->id)->orWhere('posted_by_account_id', $a->id))->count();
        if ($n >= $limit) {
            throw ValidationException::withMessages(['body' => __('Vous avez atteint la limite de :n publications en 24 heures. Réessayez plus tard.', ['n' => $limit])]);
        }
    }

    /** Refuse un commentaire si le quota horaire est atteint, ou s'il contient un lien et que le compte est récent. */
    public static function assertCanComment(PublicAccount $a, string $body): void
    {
        $limit = self::setting('spam_comments_per_hour');
        if ($limit > 0 && Comment::where('public_account_id', $a->id)->where('created_at', '>=', now()->subHour())->count() >= $limit) {
            throw ValidationException::withMessages(['body' => __('Vous avez atteint la limite de :n commentaires par heure. Réessayez plus tard.', ['n' => $limit])]);
        }
        if (self::isRecent($a) && SocialText::firstUrl($body)) {
            throw ValidationException::withMessages(['body' => __('Les liens dans les commentaires sont possibles :n jours après la création du compte.', ['n' => self::setting('spam_link_hold_days')])]);
        }
    }

    /** Compte créé depuis moins de N jours (N = réglage, 0 = jamais). */
    public static function isRecent(PublicAccount $a): bool
    {
        $days = self::setting('spam_link_hold_days');

        return $days > 0 && $a->created_at && $a->created_at->gt(now()->subDays($days));
    }

    /** Une publication de ce compte avec ce texte doit-elle être retenue ? */
    public static function shouldHold(PublicAccount $a, ?string $body, ?string $linkUrl = null): bool
    {
        return self::isRecent($a) && (SocialText::firstUrl($body) !== null || ! empty($linkUrl));
    }

    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('social_moderation_logs');
        } catch (\Throwable) {
            return false;
        }
    }
}
