<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only admins can update medicines (checked via middleware/policy)
        return true; // Authorization handled at gate/policy level
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'active_ingredient' => ['sometimes', 'nullable', 'string', 'max:255'],
            'concentration' => ['sometimes', 'nullable', 'string', 'max:100'],
            'dosage_form' => ['sometimes', 'required', 'string', 'in:tablet,capsule,syrup,suspension,cream,ointment,gel,drops,inhaler,injection,iv,suppository,patch,powder,granules'],
            'requires_prescription' => ['sometimes', 'boolean'],
            'max_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:255'],
            'package_size' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
