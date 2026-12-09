<?php

namespace App\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

trait TranslatesNavigation
{
    public static function getNavigationLabel(): string
    {
        $label = parent::getNavigationLabel();

        if ($label instanceof Htmlable) {
            return __($label->toHtml());
        }

        return __($label);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = parent::getNavigationGroup();

        if (! is_string($group)) {
            return $group;
        }

        return __($group);
    }

    public function getTitle(): string|Htmlable
    {
        $title = parent::getTitle();

        if ($title instanceof Htmlable) {
            return $title;
        }

        return __($title);
    }
}
