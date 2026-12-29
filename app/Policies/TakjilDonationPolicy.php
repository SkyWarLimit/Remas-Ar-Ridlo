<?php

namespace App\Policies;

use App\Enums\VerificationStatus;
use App\Models\TakjilDonation;
use App\Models\User;

class TakjilDonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, TakjilDonation $takjilDonation): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, TakjilDonation $takjilDonation): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator() && $takjilDonation->status === VerificationStatus::Pending;
    }

    public function verify(User $user, TakjilDonation $takjilDonation): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isOperator())
            && $takjilDonation->status === VerificationStatus::Pending;
    }

    public function reject(User $user, TakjilDonation $takjilDonation): bool
    {
        return $user->is_active
            && ($user->isAdmin() || $user->isOperator())
            && $takjilDonation->status === VerificationStatus::Pending;
    }

    public function delete(User $user, TakjilDonation $takjilDonation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function restore(User $user, TakjilDonation $takjilDonation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function forceDelete(User $user, TakjilDonation $takjilDonation): bool
    {
        return false;
    }
}