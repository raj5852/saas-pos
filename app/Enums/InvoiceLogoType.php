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
            self::Logo => __('Logo'),
            self::Name => __('Name'),
            self::Both => __('Both'),
        };
    }
}
