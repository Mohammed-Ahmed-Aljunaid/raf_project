<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use App\Models\Pharmacy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Update pharmacy working hours request.
 */
class UpdatePharmacyWorkingHoursRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() instanceof Pharmacy;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'working_hours' => ['sometimes', 'array'],
            'order_acceptance' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     * Decodes a JSON string to array because Pharmacy casts working_hours as json/array.
     */
    protected function prepareForValidation(): void
    {
        $raw = $this->input('working_hours');
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->merge(['working_hours' => $decoded]);
            }
        }
    }
}
