<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Users may see their own account; admins may see everyone.
     */
    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->is($target);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Users may edit their own account; admins may edit everyone.
     */
    public function update(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->is($target);
    }

    /**
     * Only admins may delete accounts, and never their own.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->isNot($target);
    }
}
