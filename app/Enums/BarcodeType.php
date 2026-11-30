<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BarcodeType: string implements HasLabel
{
    case Single = 'single';
    case A4 = 'a4';

    public function getLabel(): string
    {
        return match ($this) {
            self::Single => 'Single',
            self::A4 => 'A4',
        };
    }
}
