<?php

namespace App\Support;

use App\Models\Tenant\GuaranteeVersion;

/** Libellés du catalogue des formules (périodicités, statuts). */
final class CatalogLabels
{
    public const PERIODICITIES = ['monthly' => 'Mensuelle', 'quarterly' => 'Trimestrielle', 'semiannual' => 'Semestrielle', 'annual' => 'Annuelle', 'custom' => 'Personnalisée'];
    public const STATUSES = ['draft' => 'Brouillon', 'test' => 'En test', 'active' => 'Active', 'suspended' => 'Suspendue', 'archived' => 'Archivée'];

    public static function periodicity(GuaranteeVersion $v): string
    {
        if ($v->periodicity === 'custom') {
            return $v->period_months ? __('tous les :n mois', ['n' => $v->period_months]) : __('personnalisée (mois non définis)');
        }

        return isset(self::PERIODICITIES[$v->periodicity]) ? mb_strtolower(__(self::PERIODICITIES[$v->periodicity])) : (string) $v->periodicity;
    }
}
