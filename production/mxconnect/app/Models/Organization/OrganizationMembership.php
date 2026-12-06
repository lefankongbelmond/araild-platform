<?php

namespace App\Models\Organization;

use App\Models\Central\Organization;
use App\Support\OrganizationAccess;
use Illuminate\Database\Eloquent\Model;

/** Rattachement d'une personne à une organisation, avec un rôle (phase 4, lot F1 — 2026-12-16). */
class OrganizationMembership extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'history' => 'array'];

    public function account() { return $this->belongsTo(OrganizationAccount::class, 'organization_account_id'); }

    public function organization() { return $this->belongsTo(Organization::class); }

    public function roleLabel(): string
    {
        return OrganizationAccess::roleLabel($this->organization?->type, $this->role);
    }

    public function log(string $event, ?string $by = null): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = array_filter(['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by]);
        $this->history = array_slice($h, -50);
    }
}
