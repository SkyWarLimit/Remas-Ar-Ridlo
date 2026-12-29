<?php

namespace App\Enums;

enum QurbanPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Cicilan / DP',
            self::Paid => 'Lunas',
        };
    }
}