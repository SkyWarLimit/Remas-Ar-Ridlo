<?php

namespace App\Enums;

enum ZakatCategory: string
{
    case ZakatFitrah = 'zakat_fitrah';
    case ZakatMal = 'zakat_mal';
    case Fidyah = 'fidyah';
    case Infaq = 'infaq';
    case Sedekah = 'sedekah';

    public function label(): string
    {
        return match ($this) {
            self::ZakatFitrah => 'Zakat Fitrah',
            self::ZakatMal => 'Zakat Mal',
            self::Fidyah => 'Fidyah',
            self::Infaq => 'Infaq',
            self::Sedekah => 'Sedekah',
        };
    }
}