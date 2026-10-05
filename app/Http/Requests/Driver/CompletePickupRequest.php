<?php

declare(strict_types=1);

namespace App\Http\Requests\Driver;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * CompletePickupRequest
 *
 * Validates mutual handover confirmation code between driver and pharmacy (Spec Section 13, Point 55).
 */
class CompletePickupRequest extends FormRequest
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
            'handover_code' => ['nullable', 'string', 'max:20'],
        ];
    }
}
