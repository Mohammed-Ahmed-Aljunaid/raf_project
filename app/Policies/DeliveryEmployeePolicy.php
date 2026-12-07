<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DeliveryEmployee;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * DeliveryEmployeePolicy
 *
 * Restricts delivery fleet access strictly to Admin and Dispatcher roles.
 * Deletion is restricted to Admin only.
 */
class DeliveryEmployeePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,
        ]);
    }

    public function view(User $user, DeliveryEmployee $deliveryEmployee): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,
        ]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,
        ]);
    }

    public function update(User $user, DeliveryEmployee $deliveryEmployee): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,
        ]);
    }

    public function delete(User $user, DeliveryEmployee $deliveryEmployee): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}

