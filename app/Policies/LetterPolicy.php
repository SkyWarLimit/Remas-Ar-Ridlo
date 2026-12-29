<?php

namespace App\Policies;

use App\Models\Letter;
use App\Models\User;

class LetterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Letter $letter): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Letter $letter): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, Letter $letter): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, Letter $letter): bool
    {
        return false;
    }

    public function forceDelete(User $user, Letter $letter): bool
    {
        return false;
    }
}