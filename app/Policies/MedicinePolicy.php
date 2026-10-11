<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MedicinePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any medicines (Catalog Management).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can view a specific medicine card.
     */
    public function view(User $user, Medicine $medicine): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can create new medicines in the central catalog.
     */
    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can update medicine data or pricing caps.
     */
    public function update(User $user, Medicine $medicine): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can delete a medicine.
     */
    public function delete(User $user, Medicine $medicine): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
