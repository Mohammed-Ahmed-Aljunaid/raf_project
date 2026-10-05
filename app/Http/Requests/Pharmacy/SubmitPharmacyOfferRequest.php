<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * SubmitPharmacyOfferRequest
 *
 * Validates itemized quotes submitted by pharmacies for an order (Spec Section 10).
 */
class SubmitPharmacyOfferRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.availability_status' => ['required', 'string', 'in:available,partial,alternative,unavailable'],
            'items.*.available_quantity' => ['required', 'integer', 'min:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.is_alternative' => ['nullable', 'boolean'],
            'items.*.suggested_alternative_id' => ['nullable', 'exists:medicines,id'],
            'items.*.alternative_description' => ['nullable', 'string', 'max:255'],
            'items.*.expiration_date' => ['nullable', 'date'],
            'items.*.is_insurance_covered' => ['nullable', 'boolean'],
            'items.*.insurance_coverage_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.customer_share_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.pharmacist_notes' => ['nullable', 'string', 'max:500'],
            'general_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
