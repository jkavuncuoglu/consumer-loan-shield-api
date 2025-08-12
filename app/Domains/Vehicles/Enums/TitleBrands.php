<?php

namespace App\Domains\Vehicles\Enums;

enum TitleBrands: string
{
    case Clean = 'clean';
    case Salvage = 'salvage';
    case Rebuilt = 'rebuilt';
    case Flood = 'flood';

    public function label(): string
    {
        return match ($this) {
            self::Clean => 'Clean',
            self::Salvage => 'Salvage',
            self::Rebuilt => 'Rebuilt',
            self::Flood => 'Flood',
        };
    }
}
