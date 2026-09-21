<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RegisterCustomerRequest validates the incoming customer registration payload.
 */
final class RegisterCustomerRequest extends FormRequest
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
            'name'       => ['required', 'string', 'max:255'],
            'phone'      => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/', 'unique:users,phone'],
            'governorate'=> ['required', 'string'],
            'district'   => ['required', 'string'],
            'email'      => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'], // requires password_confirmation field
        ];
    }

   
    public function messages(): array
    {
        return [
            'phone.required'    => 'رقم الهاتف مطلوب.',
            'phone.regex'       => 'صيغة رقم الهاتف غير صحيحة.',
            'phone.unique'      => 'هذا رقم الهاتف مسجل بالفعل.',
            'governorate.required' => 'المحافظة مطلوبة.',
            'district.required'   => 'المديرية مطلوبة.',
            'email.email'       => 'البريد الإلكتروني غير صالح.',
            'email.unique'      => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min'      => 'كلمة المرور يجب أن تكون على الأقل :min أحرف.',
            'password.confirmed'=> 'تأكيد كلمة المرور غير متطابق.',
        ];
    }

    /**
     * Prepare data for validation (e.g., trim whitespace).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => trim($this->input('phone')),
            // trim other string fields if desired
            'name'  => trim($this->input('name')),
            'governorate' => trim($this->input('governorate')),
            'district'  => trim($this->input('district')),
            'email'   => $this->input('email') ? trim($this->input('email')) : null,
        ]);
    }
}
