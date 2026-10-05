<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RegisterRequest validates the incoming customer registration payload.
 */
final class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * For public registration, anyone can register.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/', 'unique:users,phone'],
            'governorate' => ['required', 'string'],
            'district' => ['required', 'string'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'], // requires password_confirmation field
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.regex' => 'صيغة رقم الهاتف غير صحيحة.',
            'phone.unique' => 'رقم الهاتف مسجّل مسبقاً.',
            'governorate.required' => 'المحافظة مطلوبة.',
            'district.required' => 'المديرية مطلوبة.',
            'email.email' => 'البريد الإلكتروني غير صالح.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب أن تكون على الأقل :min أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ];
    }

    /**
     * Prepare data for validation (e.g., trim whitespace).
     */
    protected function prepareForValidation(): void
    {
        $fields = ['phone', 'name', 'governorate', 'district', 'email'];
        $merged = [];

        foreach ($fields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merged[$field] = trim($this->input($field));
            }
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }
}
