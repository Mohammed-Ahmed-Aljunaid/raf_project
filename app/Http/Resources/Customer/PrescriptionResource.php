<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'image_path' => $this->image_path,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'estimated_medicine_count' => $this->estimated_medicine_count,
            'customer_count_not_sure' => (bool) $this->customer_count_not_sure,
            'patient_name' => $this->patient_name,
            'phone_number' => $this->phone_number,
            'notes' => $this->notes,
            'status' => $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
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
