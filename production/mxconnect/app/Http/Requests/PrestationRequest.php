<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Capture a prestation (maker). Validation is a separate, gated action. */
class PrestationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return \App\Support\TenantAccess::can('claims.prestations.store', $this->user());
    }

    public function rules(): array
    {
        return [
            'act_type_id' => ['required', 'integer', Rule::exists('act_types', 'id')],
            'provider_id' => ['required', 'integer'],           // central care_providers id
            'care_date'   => ['required', 'date'],
            'total'       => ['required', 'numeric', 'min:0'],  // major units, converted in controller
            // Le mode de règlement (remboursement ou tiers payant) ne se choisit pas ici : il se décide
            // ensuite dans le cadre « Règlement » du recours (remboursement) ou par la facture de l'établissement.
        ];
    }
}
