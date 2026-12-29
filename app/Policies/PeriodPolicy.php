<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Period $period): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Period $period): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Period $period): bool
    {
        return false;
    }

    public function restore(User $user, Period $period): bool
    {
        return false;
    }

    public function forceDelete(User $user, Period $period): bool
    {
        return false;
    }
}