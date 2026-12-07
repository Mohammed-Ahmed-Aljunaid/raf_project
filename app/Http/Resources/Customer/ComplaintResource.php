<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Complaint resource.
 *
 * @property int $id
 * @property int|null $order_id
 * @property ComplaintType|string $type
 * @property string $description
 * @property ComplaintStatus|string $status
 * @property float|null $refund_amount
 * @property array|null $evidence_files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ComplaintResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusValue = $this->status instanceof ComplaintStatus ? $this->status->value : (string) $this->status;
        $statusLabel = $this->status instanceof ComplaintStatus ? $this->status->label() : (string) $this->status;

        if ($statusValue === ComplaintStatus::Resolved->value) {
            $statusLabel = match (true) {
                $this->resolution === 'reject_unjustified' => 'تم الرد (مرفوضة بعد المراجعة)',
                $this->resolution === 'resupply_order' => 'تم الحل (إعادة تزويد)',
                ($this->refund_amount !== null && (float) $this->refund_amount > 0)
                    || in_array($this->resolution, ['full_refund', 'partial_refund'], true) => 'تم الحل والتعويض',
                default => 'تم الحل والرد',
            };
        }

        $resolutionLabel = match ($this->resolution) {
            'full_refund' => 'اعتماد استرداد مالي كامل للمحفظة',
            'partial_refund' => 'اعتماد استرداد مالي جزئي للمحفظة',
            'resupply_order' => 'إصدار أمر إعادة تزويد وتوصيل صنف بديل',
            'reject_unjustified' => 'رفض الشكوى لعدم ثبوت الخلل',
            default => $this->resolution,
        };

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'order_number' => $this->whenLoaded('order', fn () => $this->order?->order_number),
            'type' => $this->type instanceof ComplaintType ? $this->type->value : (string) $this->type,
            'type_label' => $this->type instanceof ComplaintType ? $this->type->label() : (string) $this->type,
            'description' => $this->description,
            'status' => $statusValue,
            'status_label' => $statusLabel,
            'resolution' => $this->resolution,
            'resolution_label' => $resolutionLabel,
            'resolution_notes' => $this->resolution_notes,
            'refund_amount' => $this->refund_amount ? (float) $this->refund_amount : null,
            'resolved_by_name' => $this->whenLoaded('resolver', fn () => $this->resolver?->name),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'evidence_files' => $this->evidence_files ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
