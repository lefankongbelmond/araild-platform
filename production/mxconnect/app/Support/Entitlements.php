<?php

namespace App\Support;

use App\Models\Central\BillingSubscription;

/**
 * Droits d'une mutuelle selon son abonnement MX-CONNECT (phase 2, lot S3 — 2026-12-08).
 *
 * Règles (appliquées par le middleware TenantSubscriptionGuard, affichées par le bandeau du back-office
 * et la page « Abonnement ») :
 *  - pas d'abonnement enregistré, ou plan sans liste de modules → TOUT reste ouvert (comportement
 *    d'avant ce lot : aucune mutuelle existante ne perd quoi que ce soit) ;
 *  - module non inclus dans le plan → consultation et exports possibles, écritures refusées ;
 *  - abonnement suspendu ou résilié → tout le back-office en LECTURE SEULE (consultation et exports
 *    garantis : les données appartiennent à la mutuelle), sauf le portail prestataire (continuité des
 *    soins), « Signaler un incident » et le mot de passe de chacun ;
 *  - plafond d'adhérents du plan → plus de nouvel adhérent (création, import) une fois le plafond atteint.
 *
 * Valeurs mémorisées pour la requête en cours seulement.
 */
final class Entitlements
{
    /** Abonnement suspendu/résilié : ces routes restent ouvertes en écriture. */
    public const ALWAYS_WRITABLE = ['portal.', 'account.', 'signal.', 'risks.store', 'incidents.store', 'settings.subscription.pay'];

    /** Routes qui ajoutent un adhérent compté dans le plafond. */
    public const MEMBER_CREATING = ['members.store', 'members.import'];

    public static function subscription(?string $mutualId = null): ?BillingSubscription
    {
        $mutualId ??= function_exists('tenant') ? (string) tenant('id') : '';
        if ($mutualId === '') {
            return null;
        }
        $bag = request()->attributes;
        $key = 'mx.entitlements.' . $mutualId;
        if (! $bag->has($key)) {
            try {
                $bag->set($key, BillingSubscription::with('plan')->where('mutual_id', $mutualId)->first());
            } catch (\Throwable) {
                $bag->set($key, null);
            }
        }

        return $bag->get($key);
    }

    /** Oublie la valeur mémorisée pour la requête en cours (après un changement d'abonnement). */
    public static function forget(): void
    {
        foreach (array_keys(request()->attributes->all()) as $k) {
            if (str_starts_with((string) $k, 'mx.entitlements.')) {
                request()->attributes->remove($k);
            }
        }
    }

    /** Abonnement suspendu ou résilié (lecture seule générale). */
    public static function isSuspended(?BillingSubscription $s = null): bool
    {
        $s ??= self::subscription();

        return $s !== null && in_array($s->status, ['suspended', 'cancelled'], true);
    }

    /** Codes des modules inclus ; null = tous (pas d'abonnement ou plan sans liste). */
    public static function modules(?BillingSubscription $s = null): ?array
    {
        $s ??= self::subscription();
        $mods = $s?->plan?->modules;
        if (! is_array($mods)) {
            return null;
        }

        return array_values(array_unique(array_merge(['core'], $mods)));
    }

    public static function includes(string $module, ?BillingSubscription $s = null): bool
    {
        $mods = self::modules($s);

        return $mods === null || in_array($module, $mods, true);
    }

    /**
     * Motif de lecture seule pour une route (null = écriture permise).
     * @return array{kind:string,message:string}|null
     */
    public static function readOnly(string $route): ?array
    {
        $s = self::subscription();
        if (! $s) {
            return null;
        }
        if (self::isSuspended($s) && ! self::alwaysWritable($route)) {
            return ['kind' => 'suspended', 'message' => $s->status === 'cancelled'
                ? __('L’abonnement MX-CONNECT de la mutuelle est résilié : l’espace est en consultation seule. Vos données restent consultables et exportables.')
                : __('L’abonnement MX-CONNECT de la mutuelle est suspendu : l’espace est en consultation seule. Vos données restent consultables et exportables.')];
        }
        $module = ProductCatalog::moduleOf($route);
        if (! self::includes($module, $s)) {
            return ['kind' => 'module', 'message' => __('Le module « :module » n’est pas inclus dans l’offre de la mutuelle : consultation seule.', ['module' => ProductCatalog::moduleLabel($module)])];
        }

        return null;
    }

    public static function alwaysWritable(string $route): bool
    {
        foreach (self::ALWAYS_WRITABLE as $p) {
            if ($route === $p || (str_ends_with($p, '.') && str_starts_with($route, $p))) {
                return true;
            }
        }

        return false;
    }

    /** Plafond d'adhérents du plan (null = sans plafond). */
    public static function memberCeiling(?BillingSubscription $s = null): ?int
    {
        $s ??= self::subscription();
        $max = $s?->plan?->max_members;

        return $max === null ? null : (int) $max;
    }

    /** Adhérents comptés dans le plafond : actifs et suspendus (pas ceux qui sont partis ou radiés). */
    public static function countedMembers(): int
    {
        return \App\Models\Tenant\Member::query()->whereIn('status', ['active', 'suspended'])->count();
    }
}
