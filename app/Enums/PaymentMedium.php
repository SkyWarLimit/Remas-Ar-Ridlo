<?php

namespace App\Enums;

enum PaymentMedium: string
{
    case Beras = 'beras';
    case Uang = 'uang';

    public function label(): string
    {
        return match ($this) {
            self::Beras => 'Beras (kg)',
            self::Uang => 'Uang (Rp)',
        };
    }
}