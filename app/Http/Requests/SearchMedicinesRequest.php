<?php

namespace App\Http\Requests;

use App\Enums\DosageForm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchMedicinesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Anyone can search medicines (customers, pharmacists, admins)
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'query' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'dosage_form' => ['sometimes', Rule::enum(DosageForm::class)],
            'manufacturer' => ['sometimes', 'string', 'max:255'],
            'active_ingredient' => ['sometimes', 'string', 'max:255'],
            'min_concentration' => ['sometimes', 'numeric'],
            'max_concentration' => ['sometimes', 'numeric'],
            'requires_prescription' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_by' => ['sometimes', 'string', 'in:name,concentration,manufacturer,created_at'],
            'sort_direction' => ['sometimes', 'string', 'in:asc,desc'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'offset' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
