<?php

namespace App\Models\Partner;

use Illuminate\Database\Eloquent\Model;

/** Version du contrat type de partenariat (lot PA2). Une version publiée n'est plus modifiable. */
class PartnerContractVersion extends Model
{
    protected $connection = 'central';
    protected $guarded = [];
    protected $casts = ['published_at' => 'datetime'];

    public const STATUSES = ['draft' => 'Brouillon', 'published' => 'En vigueur', 'retired' => 'Remplacée'];

    public static function current(): ?self
    {
        return static::where('status', 'published')->latest('published_at')->latest('id')->first();
    }

    public function sha(): string
    {
        return hash('sha256', $this->version . "\n" . $this->title . "\n" . $this->body);
    }
}
