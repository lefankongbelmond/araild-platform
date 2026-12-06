<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Rupture de stock d'un médicament dans un établissement conventionné (lot P5, 2026-12-14). */
class StockOutage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['started_on' => 'date', 'expected_on' => 'date', 'ended_on' => 'date'];

    public const STATUSES = ['open' => 'En rupture', 'resolved' => 'De nouveau disponible'];

    public function medicine() { return $this->belongsTo(Medicine::class)->withTrashed(); }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** Durée en jours (jusqu'à aujourd'hui si la rupture est en cours), au moins 1. */
    public function days(): int
    {
        return max(1, (int) $this->started_on->diffInDays($this->ended_on ?? Carbon::today()) + 1);
    }

    /** Retour prévu dépassé ? */
    public function isLate(): bool
    {
        return $this->status === 'open' && $this->expected_on && $this->expected_on->lt(Carbon::today());
    }
}
