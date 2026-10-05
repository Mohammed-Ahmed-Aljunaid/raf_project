<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignDeliveryTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() &&
               auth()->user()->hasAnyRole(['operations', 'dispatcher', 'admin', 'operations_employee']);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'delivery_employee_id' => ['required', 'integer', 'exists:delivery_employees,id'],
        ];
    }
}
