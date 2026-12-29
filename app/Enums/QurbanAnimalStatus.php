<?php

namespace App\Enums;

enum QurbanAnimalStatus: string
{
    case Registered = 'registered';
    case Paid = 'paid';
    case Slaughtered = 'slaughtered';
    case Distributed = 'distributed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::Paid => 'Siap Sembelih',
            self::Slaughtered => 'Disembelih',
            self::Distributed => 'Terdistribusi',
            self::Cancelled => 'Dibatalkan',
        };
    }
}