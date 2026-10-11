<?php

declare(strict_types=1);

namespace App\Http\Requests\Driver;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * VerifyPickupMedicineRequest
 *
 * Validates driver inspection step and expiry verification at pharmacy (Spec Section 13).
 */
class VerifyPickupMedicineRequest extends FormRequest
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
            'quantity_actual' => ['required', 'integer', 'min:0'],
            'expiration_date' => ['required', 'date'],
            'barcode_scanned' => ['nullable', 'string', 'max:100'],
            'problem_reason' => [
                'nullable',
                'string',
                'in:wrong_medicine,wrong_concentration,wrong_form,wrong_dosage_form,wrong_package,insufficient_quantity,unapproved_alternative,expired,near_expiry_unacceptable,damaged,damaged_package,missing,not_available,other',
            ],
            'problem_image' => ['nullable', 'file', 'image', 'max:5120'], // Max 5MB photo
            'driver_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
