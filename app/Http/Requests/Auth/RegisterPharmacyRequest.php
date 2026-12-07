<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\YemenPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class RegisterPharmacyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/', 'unique:pharmacies,phone'],
            'governorate' => ['required', 'string'],
            'district' => ['required', 'string'],
            'address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'license_number' => ['required', 'string', 'unique:pharmacies,license_number'],
            'license_issued_at' => ['required', 'date'],
            'license_expires_at' => ['required', 'date', 'after_or_equal:license_issued_at'],
            'license_file' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:2048'], // max 2048 KB = 2MB
            'insurance_networks' => ['nullable', 'string'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم الصيدلية مطلوب.',
            'name.string' => 'اسم الصيدلية يجب أن يكون نصًا.',
            'name.max' => 'اسم الصيدلية لا يجب أن يتجاوز 255 حرفًا.',
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصًا.',
            'phone.regex' => 'رقم الهاتف غير صالح. يجب أن يكون بالشكل الدولي يبدأ ب+ ثم أرقام.',
            'phone.unique' => 'هذا الرقم مسجل بالفعل لصيدلية أخرى.',
            'governorate.required' => 'المحافظة مطلوبة.',
            'governorate.string' => 'المحافظة يجب أن تكون نصًا.',
            'district.required' => 'المنطقة مطلوبة.',
            'district.string' => 'المنطقة يجب أن تكون نصًا.',
            'address.required' => 'العنوان مطلوب.',
            'address.string' => 'العنوان يجب أن يكون نصًا.',
            'latitude.required' => 'خط العرض مطلوب.',
            'latitude.numeric' => 'خط العرض يجب أن يكون رقمًا.',
            'longitude.required' => 'خط الطول مطلوب.',
            'longitude.numeric' => 'خط الطول يجب أن يكون رقمًا.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.string' => 'كلمة المرور يجب أن تكون نصًا.',
            'password.min' => 'كلمة المرور يجب أن تكون على الأقل 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'license_number.required' => 'رقم الترخيص مطلوب.',
            'license_number.string' => 'رقم الترخيص يجب أن يكون نصًا.',
            'license_number.unique' => 'رقم الترخيص هذا مستخدم بالفعل.',
            'license_issued_at.required' => 'تاريخ إصدار الترخيص مطلوب.',
            'license_issued_at.date' => 'تاريخ إصدار الترخيص غير صالح.',
            'license_expires_at.required' => 'تاريخ انتهاء الترخيص مطلوب.',
            'license_expires_at.date' => 'تاريخ انتهاء الترخيص غير صالح.',
            'license_expires_at.after_or_equal' => 'تاريخ انتهاء الترخيص يجب أن يكون بعد أو يساوي تاريخ الإصدار.',
            'license_file.file' => 'الملف يجب أن يكون ملفًا.',
            'license_file.mimes' => 'الملف يجب أن يكون من نوع PDF أو JPG أو PNG.',
            'license_file.max' => 'حجم الملف لا يجب أن يتجاوز 2 ميجابايت.',
            // insurance_networks nullable, no message needed unless you want to enforce format
        ];
    }

    /**
     * Prepare the data for validation.
     */
    public function prepareForValidation(): void
    {
        $rawPhone = $this->phone !== null ? Str::trim((string) $this->phone) : '';

        $this->merge([
            'name' => Str::trim($this->name),
            'phone' => $rawPhone !== '' ? YemenPhone::normalize($rawPhone) : '',
            'governorate' => Str::trim($this->governorate),
            'district' => Str::trim($this->district),
            'address' => Str::trim($this->address),
            'license_number' => Str::trim($this->license_number),
            'insurance_networks' => Str::trim($this->insurance_networks),
        ]);
    }
}
