<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InvoiceLogoType: string implements HasLabel
{
    case Logo = 'logo';
    case Name = 'name';
    case Both = 'both';

    public function getLabel(): string
    {
        return match ($this) {
            self::Logo => 'Logo',
            self::Name => 'Name',
            self::Both => 'Both',
        };
    }
}
