<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DeliveryTask;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DeliveryTaskPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any delivery tasks (Dispatcher Room).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,

        ]);
    }

    /**
     * Determine whether the user can view delivery task details and stops.
     */
    public function view(User $user, DeliveryTask $deliveryTask): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,

        ]);
    }

    /**
     * Determine whether the user can create delivery tasks.
     */
    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,

        ]);
    }

    /**
     * Determine whether the user can update or reassign delivery tasks.
     */
    public function update(User $user, DeliveryTask $deliveryTask): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,

        ]);
    }

    /**
     * Determine whether the user can reassign a delivery task to another driver.
     */
    public function reassign(User $user, DeliveryTask $deliveryTask): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Dispatcher->value,

        ]);
    }

    /**
     * Determine whether the user can delete a delivery task.
     */
    public function delete(User $user, DeliveryTask $deliveryTask): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
