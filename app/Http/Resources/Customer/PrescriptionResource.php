<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * وصفة طبية للموارد.
 *
 * @mixin Prescription
 */
class PrescriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_name' => $this->patient_name,
            'phone_number' => $this->phone_number,
            'notes' => $this->notes,
            'status' => $this->status,
            'status_label' => $this->status->label(),
            'expected_medicines' => $this->expected_medicines,
            'detected_medicines' => $this->detected_medicines,
            'analyzed_at' => $this->analyzed_at,
            'reviewed_at' => $this->reviewed_at,
            'confirmed_at' => $this->confirmed_at,
            'can_proceed_to_order' => $this->canProceedToOrder(),
            'is_final' => $this->isFinal(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
