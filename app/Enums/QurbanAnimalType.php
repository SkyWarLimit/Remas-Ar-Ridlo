<?php

namespace App\Enums;

enum QurbanAnimalType: string
{
    case Sapi = 'sapi';
    case Kambing = 'kambing';
    case Domba = 'domba';

    public function label(): string
    {
        return match ($this) {
            self::Sapi => 'Sapi',
            self::Kambing => 'Kambing',
            self::Domba => 'Domba',
        };
    }

    public function defaultMaxShares(): int
    {
        return match ($this) {
            self::Sapi => 7,
            self::Kambing, self::Domba => 1,
        };
    }

    public function codePrefix(): string
    {
        return match ($this) {
            self::Sapi => 'SP',
            self::Kambing => 'KB',
            self::Domba => 'DB',
        };
    }
}