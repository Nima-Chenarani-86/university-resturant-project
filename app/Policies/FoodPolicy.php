<?php

namespace App\Policies;

use App\Models\Food;
use App\Models\User;

class FoodPolicy
{
    /**
     * The menu is public, so anyone can browse it.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Food $food): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Food $food): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Food $food): bool
    {
        return $user->isAdmin();
    }
}
