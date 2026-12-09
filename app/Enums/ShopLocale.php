<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ShopLocale: string implements HasLabel
{
    case English = 'en';
    case Bangla = 'bn';

    public function getLabel(): string
    {
        return match ($this) {
            self::English => __('English'),
            self::Bangla => __('Bangla'),
        };
    }
}
