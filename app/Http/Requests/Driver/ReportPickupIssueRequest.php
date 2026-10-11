<?php

declare(strict_types=1);

namespace App\Http\Requests\Driver;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ReportPickupIssueRequest
 *
 * التحقق من بيانات بلاغ مشكلة أثناء استلام السائق للأدوية من الصيدلية (البند 53).
 */
class ReportPickupIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                'string',
                'in:wrong_medicine,wrong_concentration,wrong_form,wrong_dosage_form,wrong_package,insufficient_quantity,unapproved_alternative,expired,near_expiry_unacceptable,damaged,damaged_package,missing,not_available,other',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:10240'], // 10MB max image evidence
            'is_critical' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'يرجى تحديد سبب تعثر الاستلام بدقة.',
            'reason.in' => 'سبب الاستثناء غير معتمد في المنصة.',
        ];
    }
}
