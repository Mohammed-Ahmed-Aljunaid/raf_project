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
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'type' => $this->type instanceof ComplaintType ? $this->type->value : (string) $this->type,
            'type_label' => $this->type instanceof ComplaintType ? $this->type->label() : (string) $this->type,
            'description' => $this->description,
            'status' => $this->status instanceof ComplaintStatus ? $this->status->value : (string) $this->status,
            'status_label' => $this->status instanceof ComplaintStatus ? $this->status->label() : (string) $this->status,
            'refund_amount' => $this->refund_amount ? (float) $this->refund_amount : null,
            'evidence_files' => $this->evidence_files ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
