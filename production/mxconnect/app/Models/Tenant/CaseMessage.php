<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Message d'un fil de dossier (lot P1, 2026-12-10). */
class CaseMessage extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** Phrases enregistrées par le système (stockées en français, traduites à l'affichage). */
    public const SYSTEM = ['Réclamation acceptée.', 'Réclamation refusée.', 'Réclamation retirée par l’établissement.', 'Fil clos par la mutuelle.'];

    public function displayBody(): string
    {
        return $this->side === 'system' ? __($this->body) : (string) $this->body;
    }

    public function thread() { return $this->belongsTo(CaseThread::class, 'case_thread_id'); }
}
