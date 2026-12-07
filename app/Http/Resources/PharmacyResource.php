<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * PharmacyResource transforms the Pharmacy model into a safe JSON API response.
 *
 * @mixin Pharmacy
 */
final class PharmacyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,

            // Location
            'governorate' => $this->governorate,
            'district' => $this->district,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,

            // License Details
            'license_number' => $this->license_number,
            'license_issued_at' => $this->dateToYmd($this->license_issued_at),
            'license_expires_at' => $this->dateToYmd($this->license_expires_at),
            'license_file_url' => $this->license_file ? Storage::url($this->license_file) : null,

            // Networks
            'insurance_networks' => $this->insurance_networks,

            // Status & Operations
            'status' => $this->status instanceof PharmacyStatus ? $this->status->value : $this->status,
            'order_acceptance' => (bool) ($this->order_acceptance ?? true),
            'working_hours' => $this->working_hours,

            // Phone verification flag & timestamp
            'phone_verified' => $this->isPhoneVerified(),
            'phone_verified_at' => $this->dateToIso($this->phone_verified_at),

            // Roles
            'roles' => $this->getRoleNames(),

            // Timestamps
            'created_at' => $this->dateToIso($this->created_at),
            'updated_at' => $this->dateToIso($this->updated_at),
        ];
    }

    /**
     * Convert a date value to ISO 8601 string.
     *
     * @param  mixed  $date
     */
    private function dateToIso($date): ?string
    {
        if ($date === null) {
            return null;
        }

        /** @phpstan-var Carbon $date */
        $date = Carbon::parse($date);

        return $date->toIso8601String();
    }

    /**
     * Convert a date value to Y-m-d string.
     *
     * @param  mixed  $date
     */
    private function dateToYmd($date): ?string
    {
        if ($date === null) {
            return null;
        }

        /** @phpstan-var Carbon $date */
        $date = Carbon::parse($date);

        return $date->format('Y-m-d');
    }
}
