<?php

namespace App\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasLabel;

enum PanelColor: string implements HasLabel
{
    case Slate = 'slate';
    case Gray = 'gray';
    case Zinc = 'zinc';
    case Neutral = 'neutral';
    case Stone = 'stone';
    case Mauve = 'mauve';
    case Olive = 'olive';
    case Mist = 'mist';
    case Taupe = 'taupe';
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Yellow = 'yellow';
    case Lime = 'lime';
    case Green = 'green';
    case Emerald = 'emerald';
    case Teal = 'teal';
    case Cyan = 'cyan';
    case Sky = 'sky';
    case Blue = 'blue';
    case Indigo = 'indigo';
    case Violet = 'violet';
    case Purple = 'purple';
    case Fuchsia = 'fuchsia';
    case Pink = 'pink';
    case Rose = 'rose';

    public function getLabel(): string
    {
        return __(ucfirst($this->value));
    }

    public function optionLabel(): string
    {
        $swatch = e($this->palette()[500]);

        return '<span style="display:inline-flex;align-items:center;gap:0.5rem"><span style="display:inline-block;width:0.875rem;height:0.875rem;border-radius:9999px;background-color:'.$swatch.';box-shadow:inset 0 0 0 1px rgba(0,0,0,.15)"></span><span>'.e($this->getLabel()).'</span></span>';
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $color) {
            $options[$color->value] = $color->optionLabel();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function palette(): array
    {
        return Color::all()[$this->value];
    }
}
