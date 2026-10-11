<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any orders (Operations Room).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,

        ]);
    }

    /**
     * Determine whether the user can view order details and audits.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,

        ]);
    }

    /**
     * Determine whether the user can create orders (Customers create via API/App).
     */
    public function create(User $user): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,
        ]);
    }

    /**
     * Determine whether the user can update order details or handle restocking.
     */
    public function update(User $user, Order $order): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,
        ]);
    }

    /**
     * Determine whether the user can cancel an order operationally.
     */
    public function cancel(User $user, Order $order): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,
        ]) && $order->canBeCancelled();
    }

    /**
     * Determine whether the user can handle restocking and re-routing.
     */
    public function restock(User $user, Order $order): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
            UserRole::Operations->value,
        ]);
    }

    /**
     * Determine whether the user can delete an order (Super Admin only).
     */
    public function delete(User $user, Order $order): bool
    {
        return $user->hasRole([
            UserRole::Admin->value,
        ]);
    }
}
