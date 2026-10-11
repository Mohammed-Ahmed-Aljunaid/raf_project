<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
        $user = $user ?? Auth::user();

        return DB::transaction(function () use ($user, $data) {
            if (! empty($data['is_default'])) {
                $user->customerAddresses()->where('is_default', true)->update(['is_default' => false]);
            }

            return $user->customerAddresses()->create($data);
        });
    }
}
