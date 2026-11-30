<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Customers only see their own orders; admins see all of them.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->is($order->user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->is($order->user);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->is($order->user);
    }
}
