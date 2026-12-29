<?php

namespace App\Policies;

use App\Enums\VerificationStatus;
use App\Models\User;
use App\Models\ZakatTransaction;

class ZakatTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ZakatTransaction $zakatTransaction): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator() && $zakatTransaction->status === VerificationStatus::Pending;
    }

    public function verify(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isOperator())
            && $zakatTransaction->status === VerificationStatus::Pending;
    }

    public function reject(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isOperator())
            && $zakatTransaction->status === VerificationStatus::Pending;
    }

    public function delete(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function forceDelete(User $user, ZakatTransaction $zakatTransaction): bool
    {
        return false;
    }
}