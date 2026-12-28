<?php

namespace App\Enums;

enum SubmissionSource: string
{
    case WalkIn = 'walk_in';
    case SelfService = 'self_service';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Datang Langsung (Walk-In)',
            self::SelfService => 'Pengajuan Mandiri',
        };
    }
}