<?php

namespace App\Models\Partner;

use App\Models\Central\Organization;
use Illuminate\Database\Eloquent\Model;

/** Programme d'une organisation partenaire : code de parrainage (lot PA1, 2026-12-30). */
class PartnerProfile extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['history' => 'array', 'payout_phone_set_at' => 'datetime'];

    public const STATUSES = ['active' => 'Actif', 'paused' => 'Suspendu'];

    public function organization() { return $this->belongsTo(Organization::class); }

    public function link(): string
    {
        return rtrim((string) config('app.url'), '/') . '/?ref=' . $this->code;
    }

    public function log(string $event, ?string $by = null, array $extra = []): void
    {
        $h = (array) ($this->history ?? []);
        $h[] = ['at' => now()->toIso8601String(), 'event' => $event, 'by' => $by] + $extra;
        $this->history = array_slice($h, -50);
    }
}
