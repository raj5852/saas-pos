<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

trait TranslatesResourceLabels
{
    public static function getModelLabel(): string
    {
        return __(parent::getModelLabel());
    }

    public static function getPluralModelLabel(): string
    {
        $label = static::$pluralModelLabel ?? static::getPluralLabel();

        if (filled($label)) {
            return __($label);
        }

        return __(Str::plural(parent::getModelLabel()));
    }
}
