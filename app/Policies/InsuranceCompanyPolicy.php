<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InsuranceCompany;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * InsuranceCompanyPolicy
 *
 * سياسة الصلاحيات الخاصة بإدارة شركات وشبكات التأمين الطبي.
 * محصورة حصرياً بمدير النظام (Admin).
 */
class InsuranceCompanyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function view(User $user, InsuranceCompany $insuranceCompany): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function update(User $user, InsuranceCompany $insuranceCompany): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function delete(User $user, InsuranceCompany $insuranceCompany): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
