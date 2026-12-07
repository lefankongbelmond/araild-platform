<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Demande de l'entreprise (ajout ou retrait d'un salarié), appliquée par la mutuelle (lot E2a). */
class CollectiveRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'effective_on' => 'date', 'decided_at' => 'datetime'];

    public const KINDS = ['add' => 'Ajout d’un salarié', 'remove' => 'Retrait d’un salarié'];

    public const STATUSES = ['pending' => 'En attente de la mutuelle', 'applied' => 'Appliquée', 'rejected' => 'Refusée', 'withdrawn' => 'Retirée par l’entreprise'];

    public function contract() { return $this->belongsTo(CollectiveContract::class, 'collective_contract_id'); }

    public function worker() { return $this->belongsTo(CollectiveContractMember::class, 'collective_contract_member_id'); }

    public function kindLabel(): string { return __(self::KINDS[$this->kind] ?? $this->kind); }

    public function statusLabel(): string { return __(self::STATUSES[$this->status] ?? $this->status); }

    /** Nom affiché de la personne concernée. */
    public function personName(): string
    {
        if ($this->kind === 'add') {
            return trim(($this->payload['last_name'] ?? '') . ' ' . ($this->payload['first_name'] ?? ''));
        }
        $m = $this->worker?->member;

        return $m ? trim($m->last_name . ' ' . $m->first_name) : '—';
    }

    public function employeeNumber(): ?string
    {
        return $this->kind === 'add' ? ($this->payload['employee_number'] ?? null) : $this->worker?->employee_number;
    }
}
