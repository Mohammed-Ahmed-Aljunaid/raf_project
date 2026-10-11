<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * UserPolicy
 *
 * سياسة الصلاحيات الخاصة بإدارة موظفي ومستخدمي المنصة وتعيين الأدوار.
 * محصورة حصرياً بمدير النظام (Admin).
 */
class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function view(User $user, User $model): bool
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

    public function update(User $user, User $model): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }

    public function delete(User $user, User $model): bool
    {
        // منع المدير من حذف حسابه الشخصي لمنع الإغلاق غير المقصود للنظام
        if ($user->id === $model->id) {
            return false;
        }

        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
