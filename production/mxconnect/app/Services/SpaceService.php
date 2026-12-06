<?php

namespace App\Services;

use App\Models\Central\AccountLink;
use App\Models\Central\AccountLinkToken;
use App\Models\Central\Mutual;
use App\Models\Central\PublicAccount;
use App\Support\NetworkAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * « Mes espaces » (écosystème, phase 2, lot S4 — 2026-12-09).
 *
 * Une personne peut avoir plusieurs comptes : compte personnel (réseau social, portail adhérent),
 * administration du réseau, espace prestataire, personnel d'une ou plusieurs mutuelles. Les comptes
 * ne sont PAS fusionnés ; le compte personnel peut garder des liens CONFIRMÉS vers les autres :
 *  - réseau / prestataire : les deux sessions sont ouvertes au même moment dans le même navigateur ;
 *  - personnel d'une mutuelle : jeton à usage unique (10 min) émis depuis le back-office de la
 *    mutuelle par la personne connectée, puis accepté depuis le compte personnel.
 * Un lien n'ouvre RIEN : chaque espace demande toujours sa propre connexion et sa double
 * authentification. Le lien sert de raccourci et de sélecteur.
 */
class SpaceService
{
    public const TOKEN_MINUTES = 10;

    /** Espaces ouverts dans ce navigateur (sessions du domaine central). */
    public function openSessions(): array
    {
        $out = [];
        if ($m = auth('member')->user()) {
            $out[] = ['kind' => 'member', 'product' => 'MX-CONNECT COMMUNITY', 'title' => __('Compte personnel'), 'name' => $m->name, 'url' => route('social.home')];
        }
        if ($p = auth('provider')->user()) {
            $out[] = ['kind' => 'provider', 'product' => 'MX-CONNECT PROVIDER', 'title' => __('Espace prestataire'), 'name' => $p->name, 'url' => route('pro.dashboard'), 'id' => $p->id];
        }
        if ($o = auth('org')->user()) {
            $out[] = ['kind' => 'organization', 'product' => 'MX-CONNECT FEDERATION · ENTREPRISE', 'title' => __('Espace organisation'), 'name' => $o->name, 'url' => route('org.dashboard'), 'id' => $o->id];
        }
        if ($n = auth('network')->user()) {
            $out[] = ['kind' => 'network', 'product' => 'MX-CONNECT', 'title' => __('Administration du réseau'), 'name' => $n->name, 'url' => NetworkAccess::home($n), 'id' => $n->id];
        }

        return $out;
    }

    public function links(PublicAccount $a)
    {
        return AccountLink::with('mutual')->where('public_account_id', $a->id)->orderBy('kind')->orderBy('label')->get();
    }

    /** Relier l'espace réseau, prestataire ou organisation ouvert en même temps dans ce navigateur. */
    public function linkOpenSession(PublicAccount $a, string $kind): AccountLink
    {
        $user = match ($kind) {
            'network' => auth('network')->user(),
            'provider' => auth('provider')->user(),
            'organization' => auth('org')->user(),
            default => null,
        };
        if (! $user) {
            throw new OrganizationRefusal(__('Connectez-vous d’abord à cet espace dans ce navigateur, puis revenez ici.'));
        }

        return $this->store($a, $kind, (int) $user->id, null, $user->name . ($user->email ? ' · ' . $user->email : ''));
    }

    /** Jeton émis par le back-office d'une mutuelle pour la personne connectée (texte clair renvoyé une fois). */
    public function issueStaffToken(Mutual $mutual, int $userId, string $label): string
    {
        $token = Str::random(64);
        AccountLinkToken::where('mutual_id', $mutual->id)->where('target_id', $userId)->whereNull('used_at')->delete();
        AccountLinkToken::create(['token_hash' => hash('sha256', $token), 'mutual_id' => $mutual->id, 'target_id' => $userId,
            'label' => mb_substr($label, 0, 190), 'expires_at' => now()->addMinutes(self::TOKEN_MINUTES)]);

        return $token;
    }

    /** Jeton valide (non utilisé, non expiré) ou null. */
    public function findToken(string $token): ?AccountLinkToken
    {
        if (! preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return null;
        }
        $t = AccountLinkToken::with('mutual')->where('token_hash', hash('sha256', $token))->first();

        return ($t && ! $t->used_at && $t->expires_at->isFuture() && $t->mutual) ? $t : null;
    }

    public function acceptToken(PublicAccount $a, string $token): AccountLink
    {
        return DB::connection('central')->transaction(function () use ($a, $token) {
            $t = $this->findToken($token);
            $t = $t ? AccountLinkToken::whereKey($t->id)->lockForUpdate()->first() : null;
            if (! $t || $t->used_at) {
                throw new OrganizationRefusal(__('Ce lien n’est plus valable : recommencez depuis le back-office de la mutuelle.'));
            }
            $t->update(['used_at' => now()]);

            return $this->store($a, 'mutual_staff', (int) $t->target_id, $t->mutual_id, $t->label);
        });
    }

    public function unlink(PublicAccount $a, int $id): void
    {
        AccountLink::where('public_account_id', $a->id)->whereKey($id)->delete();
    }

    /** Adresse d'ouverture d'un espace relié (la connexion de l'espace reste demandée). */
    public function openUrl(AccountLink $l): string
    {
        return match ($l->kind) {
            'network' => route('network.login'),
            'provider' => route('pro.dashboard'),
            'organization' => route('org.dashboard'),
            default => $this->mutualUrl($l->mutual),
        };
    }

    public function mutualUrl(?Mutual $m): string
    {
        $domain = $m?->domains()->value('domain');
        if (! $domain) {
            return route('home.login');
        }

        return (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https') . '://' . $domain
            . (($port = parse_url((string) config('app.url'), PHP_URL_PORT)) ? ':' . $port : '') . '/';
    }

    private function store(PublicAccount $a, string $kind, int $targetId, ?string $mutualId, string $label): AccountLink
    {
        $existing = AccountLink::where('public_account_id', $a->id)->where('kind', $kind)->where('target_id', $targetId)
            ->where(fn ($q) => $mutualId ? $q->where('mutual_id', $mutualId) : $q->whereNull('mutual_id'))->first();
        if ($existing) {
            $existing->update(['label' => mb_substr($label, 0, 190), 'confirmed_at' => now()]);

            return $existing;
        }

        return AccountLink::create(['public_account_id' => $a->id, 'kind' => $kind, 'target_id' => $targetId, 'mutual_id' => $mutualId,
            'label' => mb_substr($label, 0, 190), 'confirmed_at' => now()]);
    }
}
