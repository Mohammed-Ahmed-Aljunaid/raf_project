<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ComplaintPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any complaints (Support Queue).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Support->value,

        ]);
    }

    /**
     * Determine whether the user can view a specific complaint and its evidence.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Support->value,

        ]);
    }

    /**
     * Determine whether the user can create complaints (via admin/support).
     */
    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Support->value,
        ]);
    }

    /**
     * Determine whether the user can update complaint status or investigation notes.
     */
    public function update(User $user, Complaint $complaint): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Support->value,
        ]);
    }

    /**
     * Determine whether the user can resolve or issue refunds for complaints.
     */
    public function resolve(User $user, Complaint $complaint): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Support->value,
        ]);
    }

    /**
     * Determine whether the user can delete complaints.
     */
    public function delete(User $user, Complaint $complaint): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
