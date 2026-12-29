<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Event $event): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Event $event): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, Event $event): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function forceDelete(User $user, Event $event): bool
    {
        return false;
    }
}