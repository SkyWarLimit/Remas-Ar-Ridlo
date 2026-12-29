<?php

namespace App\Policies;

use App\Models\AppSetting;
use App\Models\User;

class AppSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, AppSetting $appSetting): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AppSetting $appSetting): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, AppSetting $appSetting): bool
    {
        return false;
    }
}