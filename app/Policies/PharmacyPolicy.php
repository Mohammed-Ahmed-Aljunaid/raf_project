<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PharmacyPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any pharmacies.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::PharmacyApprover->value,

        ]);
    }

    /**
     * Determine whether the user can view the pharmacy details.
     */
    public function view(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::PharmacyApprover->value,

        ]);
    }

    /**
     * Determine whether the user can create pharmacies.
     */
    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can update the pharmacy.
     */
    public function update(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::PharmacyApprover->value,
        ]);
    }

    /**
     * Determine whether the user can delete the pharmacy.
     */
    public function delete(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    /**
     * Determine whether the user can approve or reject pharmacy licenses.
     */
    public function approve(User $user, Pharmacy $pharmacy): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::PharmacyApprover->value,
        ]);
    }
}
