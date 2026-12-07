<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Order Audit resource.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $actor_role
 * @property string $action
 * @property string|null $from_status
 * @property string|null $to_status
 * @property string|null $description
 * @property array|null $changes
 * @property Carbon|null $created_at
 */
class OrderAuditResource extends JsonResource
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
            'user_id' => $this->user_id,
            'actor_role' => $this->actor_role,
            'action' => $this->action,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'description' => $this->description,
            'changes' => $this->changes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
