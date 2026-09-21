<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update customer notification preferences request.
 */
class UpdateNotificationPreferencesRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // We expect the notification preferences to be an array of keys (notification types) that are enabled.
        // We'll validate that the input is an array and that each key is a valid notification type.
        // For simplicity, we'll just validate that it's an array. The application can define valid keys elsewhere.
        return [
            'notification_preferences' => ['required', 'array'],
            'notification_preferences.*' => ['string', 'max:50'], // Each preference key is a string with max length
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure the input is an array. If it's a JSON string, we decode it.
        $input = $this->input('notification_preferences');
        if (is_string($input)) {
            $this->merge([
                'notification_preferences' => json_decode($input, true),
            ]);
        }
    }
}