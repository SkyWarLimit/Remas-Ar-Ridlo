<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\QurbanAnimal;
use App\Models\User;
use App\Services\QurbanService;

class QurbanAnimalPolicy
{
    public function __construct(
        private readonly QurbanService $qurbanService
    ) {}

    public function viewAny(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === UserRole::SystemAdmin) {
            return true;
        }

        $access = $this->qurbanService->getAccessSettings();

        if ($user->role === UserRole::Operator) {
            return (bool) ($access['allow_operator'] ?? false);
        }

        if ($user->role === UserRole::Pengawas) {
            return (bool) ($access['allow_pengawas'] ?? false);
        }

        return false;
    }

    public function view(User $user, QurbanAnimal $qurbanAnimal): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === UserRole::SystemAdmin) {
            return true;
        }

        if ($user->role === UserRole::Operator) {
            return (bool) ($this->qurbanService->getAccessSettings()['allow_operator'] ?? false);
        }

        return false;
    }

    public function update(User $user, QurbanAnimal $qurbanAnimal): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, QurbanAnimal $qurbanAnimal): bool
    {
        return $this->create($user);
    }

    public function restore(User $user, QurbanAnimal $qurbanAnimal): bool
    {
        return $user->is_active && $user->role === UserRole::SystemAdmin;
    }

    public function manageParticipants(User $user, QurbanAnimal $qurbanAnimal): bool
    {
        return $this->create($user);
    }
}