<?php

namespace App\Models;

use App\Enums\BarcodeType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'logo',
    'company_name',
    'email',
    'phone',
    'address',
    'invoice_logo_type',
    'invoice_design',
    'barcode_type',
    'low_stock_quantity',
    'currency',
])]
class Setting extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (Setting $setting): void {
            $setting->invoice_logo_type ??= InvoiceLogoType::Logo;
            $setting->invoice_design ??= InvoiceDesign::A4;
            $setting->barcode_type ??= BarcodeType::Single;
            $setting->low_stock_quantity ??= 0;
            $setting->currency ??= 'BDT';
        });
    }

    public static function current(): self
    {
        $setting = static::query()->first();

        if ($setting !== null) {
            return $setting;
        }

        $setting = new static;
        $setting->tenant_id = Auth::user()?->tenant_id;
        $setting->save();

        return $setting;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_logo_type' => InvoiceLogoType::class,
            'invoice_design' => InvoiceDesign::class,
            'barcode_type' => BarcodeType::class,
            'low_stock_quantity' => 'integer',
        ];
    }
}
