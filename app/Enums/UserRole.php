<?php

namespace App\Enums;

enum UserRole: string
{
    case SystemAdmin = 'system_admin';
    case Operator = 'operator';
    case Pengawas = 'pengawas';

    public function label(): string
    {
        return match ($this) {
            self::SystemAdmin => 'System Admin',
            self::Operator => 'Operator',
            self::Pengawas => 'Pengawas',
        };
    }
}