<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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
                $filename = basename((string) $value);
                $userId = $this->user()?->id;
                $isOwnedFile = $userId !== null && str_starts_with($filename, "u{$userId}_");

                if (! $isOwnedFile || ! Storage::disk('public')->exists('temporary/prescriptions/'.$filename)) {
                    $fail('مسار ملف الوصفة غير صالح أو غير مصرح لك بالوصول إليه.');
                }
            }],
            'address_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_addresses', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],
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
