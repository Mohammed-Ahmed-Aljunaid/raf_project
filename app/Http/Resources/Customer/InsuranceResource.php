<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\InsuranceStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Insurance resource.
 *
 * @property int $id
 * @property string $company_name
 * @property string $network_or_plan
 * @property string $membership_number
 * @property string|null $policy_number
 * @property string|null $card_image_path
 * @property string $expiration_date
 * @property array|null $policy_holder_info
 * @property InsuranceStatus $status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class InsuranceResource extends JsonResource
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
            'company_name' => $this->company_name,
            'network_or_plan' => $this->network_or_plan,
            'membership_number' => $this->membership_number,
            'policy_number' => $this->policy_number,
            'card_image_url' => $this->card_image_path ? asset('storage/'.$this->card_image_path) : null,
            'expiration_date' => $this->expiration_date ? Carbon::parse($this->expiration_date)->toIso8601String() : null,
            'policy_holder_info' => $this->policy_holder_info,
            'status' => $this->status instanceof InsuranceStatus ? [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ] : [
                'value' => (string) $this->status,
                'label' => (string) $this->status,
            ],
            'is_active' => $this->status instanceof InsuranceStatus ? $this->status->isActive() : false,
            'is_expired' => $this->status instanceof InsuranceStatus ? $this->status->isExpired() : false,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
