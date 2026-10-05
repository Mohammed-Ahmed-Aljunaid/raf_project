<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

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
        return $this->user() !== null && $this->user()->hasRole('pharmacy');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'working_hours' => ['sometimes', 'string'], // We'll store as JSON string, but validate as string (or you can use json rule if available)
            'order_acceptance' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // If working_hours is an array, convert to JSON string
        if ($this->has('working_hours') && is_array($this->input('working_hours'))) {
            $this->merge(['working_hours' => json_encode($this->input('working_hours'))]);
        }
    }
}
