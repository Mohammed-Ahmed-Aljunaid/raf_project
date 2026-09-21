<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * CustomerResource transforms the User model into a safe JSON API response for customer registration.
 *
 * @mixin \App\Models\User
 */
final class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'phone'             => $this->phone,
            'email'             => $this->email,
            'governorate'       => $this->governorate,
            'district'          => $this->district,

            // Status as string (from enum)
            'status'            => $this->status instanceof \App\Enums\UserStatus
                                    ? $this->status->value
                                    : $this->status,

            // Phone verification flag
            'phone_verified'    => $this->isPhoneVerified(),

            // Phone verification timestamp (ISO 8601)
            'phone_verified_at' => $this->dateToIso($this->phone_verified_at),

            // Roles (from Spatie)
            'roles'             => $this->getRoleNames(),

            'created_at'        => $this->dateToIso($this->created_at),
            'updated_at'        => $this->dateToIso($this->updated_at),
        ];
    }

    /**
     * Convert a date value to ISO 8601 string.
     *
     * @param  mixed  $date
     * @return string|null
     */
    private function dateToIso($date): ?string
    {
        if ($date === null) {
            return null;
        }

        /** @phpstan-var \Carbon\Carbon $date */
        $date = \Carbon\Carbon::parse($date);

        return $date->toIso8601String();
    }
}