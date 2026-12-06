<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Séjour hospitalier d'un bénéficiaire (lot P4, 2026-12-13). Données administratives seulement :
 * dates, type de séjour, urgence. Jamais de diagnostic ni de motif médical.
 */
class HospitalStay extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['admitted_on' => 'date', 'discharged_on' => 'date', 'emergency' => 'boolean'];

    public const KINDS = ['full' => 'Hospitalisation complète', 'day' => 'Hospitalisation de jour'];
    public const STATUSES = ['open' => 'En cours', 'discharged' => 'Sortie enregistrée', 'cancelled' => 'Annulé'];

    public function member()      { return $this->belongsTo(Member::class); }
    public function dependent()   { return $this->belongsTo(Dependent::class); }
    public function prestations() { return $this->hasMany(Prestation::class, 'hospital_stay_id'); }

    public function label(): string
    {
        return $this->reference ?: 'SEJ-' . $this->id;
    }

    public function kindLabel(): string
    {
        return __(self::KINDS[$this->kind] ?? $this->kind);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** Nom de la personne hospitalisée (adhérent ou ayant droit). */
    public function personName(): string
    {
        $p = $this->dependent_id ? $this->dependent : $this->member;

        return trim(($p?->last_name ?? '') . ' ' . ($p?->first_name ?? ''));
    }

    /** Journées d'hospitalisation : sortie (ou aujourd'hui) moins entrée, au moins 1. */
    public function days(): int
    {
        $end = $this->discharged_on ?? Carbon::today();

        return max(1, (int) $this->admitted_on->diffInDays($end));
    }
}
