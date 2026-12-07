<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/** Ligne d'un appel groupé : une échéance d'un salarié (montants figés à l'émission). */
class CollectiveCallLine extends Model
{
    protected $guarded = [];
    protected $casts = ['due_date' => 'date', 'called_minor' => 'integer', 'employer_minor' => 'integer', 'worker_minor' => 'integer'];

    public function call() { return $this->belongsTo(CollectiveCall::class, 'collective_call_id'); }

    public function worker() { return $this->belongsTo(CollectiveContractMember::class, 'collective_contract_member_id'); }

    public function member() { return $this->belongsTo(Member::class); }

    public function schedule() { return $this->belongsTo(ContributionSchedule::class, 'schedule_id'); }
}
