<?php

namespace App\Enums;

enum PeriodType: string
{
    case Ramadan = 'ramadan';
    case IdulAdha = 'idul_adha';

    public function label(): string
    {
        return match ($this) {
            self::Ramadan => 'Ramadan',
            self::IdulAdha => 'Idul Adha',
        };
    }
}