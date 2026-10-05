<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * إنشاء عنوان عميل جديد.
 */
class CreateCustomerAddressAction
{
    /**
     * Execute the action.
     *
     * @param  array<string, mixed>  $data  Validated data from the request
     */
    public function execute(array $data, ?User $user = null): CustomerAddress
    {
        // Ensure we have an authenticated user
        $user = $user ?? Auth::user();
        if (! $user) {
            throw ValidationException::withMessages([
                'user' => ['غير مصرح به.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            // If setting as default, unset any existing default address for this user
            if (! empty($data['is_default'])) {
                CustomerAddress::where('user_id', $user->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            // Create the address
            return CustomerAddress::create([
                'user_id' => $user->id,
                'label' => $data['label'],
                'governorate' => $data['governorate'],
                'district' => $data['district'],
                'description' => $data['description'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'notes' => $data['notes'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_default' => ! empty($data['is_default']),
            ]);
        });
    }
}
