<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;

/**
 * Analyze prescription for reader request.
 */
class ReadPrescriptionAnalyzeRequest extends FormRequest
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
            'file_path' => ['required', 'string', function ($attribute, $value, $fail) {
                // Check if the file exists in the temporary/prescriptions folder on the public disk.
                if (! Storage::disk('public')->exists('temporary/prescriptions/'.basename($value))) {
                    $fail('The file path is invalid.');
                }
            }],
            'expected_count' => ['nullable', 'integer', 'min:1'],
            'expected_medicines_count' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('file_path') && $this->route('id')) {
            $this->merge([
                'file_path' => (string) $this->route('id'),
            ]);
        }

        if ($this->has('expected_medicines_count') && ! $this->has('expected_count')) {
            $this->merge([
                'expected_count' => $this->input('expected_medicines_count'),
            ]);
        }
    }
}
