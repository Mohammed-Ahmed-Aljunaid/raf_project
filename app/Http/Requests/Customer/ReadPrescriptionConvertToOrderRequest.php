<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;

/**
 * Convert prescription reader results to order request.
 */
class ReadPrescriptionConvertToOrderRequest extends FormRequest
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
            // We expect the analysis results to be passed in the request? Or we retrieve from cache?
            // We'll retrieve from cache, so we don't need to validate analysis results here.
            // But we can also accept them in the request and verify they match the cache? We'll skip for now.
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
    }
}
