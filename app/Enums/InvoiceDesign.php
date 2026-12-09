<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InvoiceDesign: string implements HasLabel
{
    case A4 = 'a4';
    case PosPrinter = 'pos_printer';

    public function getLabel(): string
    {
        return match ($this) {
            self::A4 => __('A4'),
            self::PosPrinter => __('Pos printer'),
        };
    }

    public function invoiceView(): string
    {
        return match ($this) {
            self::A4 => 'a4invoice',
            self::PosPrinter => 'pos-invoice',
        };
    }

    public function chalanView(): string
    {
        return match ($this) {
            self::A4 => 'sale-chalan',
            self::PosPrinter => 'sale-chalan-pos',
        };
    }
}
