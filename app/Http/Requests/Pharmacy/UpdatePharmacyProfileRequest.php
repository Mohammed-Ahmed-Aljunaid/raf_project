<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Update pharmacy profile request.
 */
class UpdatePharmacyProfileRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'regex:/^(\+967|00967)?[5-7]\d{7}$/', 'unique:pharmacies,phone,'.Auth::id()],
            'governorate' => ['sometimes', 'string', 'max:255'],
            'district' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string'],
            'latitude' => ['sometimes', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('name')) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
        if ($this->has('phone')) {
            $this->merge(['phone' => trim($this->input('phone'))]);
        }
        if ($this->has('governorate')) {
            $this->merge(['governorate' => trim($this->input('governorate'))]);
        }
        if ($this->has('district')) {
            $this->merge(['district' => trim($this->input('district'))]);
        }
        if ($this->has('address')) {
            $this->merge(['address' => trim($this->input('address'))]);
        }
    }
}
