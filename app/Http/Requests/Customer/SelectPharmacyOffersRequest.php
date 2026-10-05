<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * SelectPharmacyOffersRequest
 *
 * Validates customer's selection of medicines and order splitting across pharmacies (Spec Section 11).
 */
class SelectPharmacyOffersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'selections' => ['required', 'array', 'min:1'],
            'selections.*.pharmacy_offer_item_id' => ['required', 'integer', 'exists:pharmacy_offer_items,id'],
            'selections.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
