<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Models\OrderAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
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
     * @return CustomerAddress
     */
    public function execute(array $data): CustomerAddress
    {
        // Ensure we have an authenticated user
        $user = Auth::user();
        if (! $user || ! $user->hasRole('customer')) {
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
            $address = CustomerAddress::create([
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

            // Log the action
            OrderAudit::create([
                // Note: We don't have an order yet, but we can log to a general audit or leave order_id null.
                // Since this is an address, we might want to log in a different audit table.
                // However, the requirement says to use OrderAudit. Let's assume we are creating an audit for address.
                // We'll set order_id to null and describe the action.
                'order_id' => null,
                'user_id' => $user->id,
                'action' => 'address_created',
                'description' => "تم إنشاء عنوان جديد: {$data['label']}",
                'changes' => [
                    'before' => null,
                    'after' => $address->toArray(),
                ],
            ]);

            return $address;
        });
    }
}
