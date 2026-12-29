<?php

namespace App\Policies;

use App\Models\RoutineSchedule;
use App\Models\User;

class RoutineSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, RoutineSchedule $routineSchedule): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, RoutineSchedule $routineSchedule): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, RoutineSchedule $routineSchedule): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, RoutineSchedule $routineSchedule): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function forceDelete(User $user, RoutineSchedule $routineSchedule): bool
    {
        return false;
    }
}