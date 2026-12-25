<?php

namespace App\Enums;

enum GameVersion: string
{
    case Poe1 = 'poe1';
    case Poe2 = 'poe2';

    public function label(): string
    {
        return match ($this) {
            self::Poe1 => 'Path of Exile',
            self::Poe2 => 'Path of Exile 2',
        };
    }
}
