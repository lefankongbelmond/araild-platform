<?php

namespace App\Models\Partner;

use Illuminate\Database\Eloquent\Model;

/** Candidature au programme partenaire (lot PA1, 2026-12-30). */
class PartnerApplication extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['decided_at' => 'datetime'];

    public const KINDS = ['individual' => 'Personne (indépendant)', 'company' => 'Entreprise', 'association' => 'Association ou ONG', 'other' => 'Autre'];
    public const STATUSES = ['new' => 'À examiner', 'approved' => 'Acceptée', 'rejected' => 'Refusée'];
}
