<?php

namespace App\Models;

use App\Enums\BarcodeType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Enums\PanelColor;
use App\Enums\ShopLocale;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\PurgesPublicUpload;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
    'primary_color',
    'locale',
    'order_sms_template',
])]
class Setting extends Model
{
    use BelongsToTenant;
    use PurgesPublicUpload;

    private const CURRENCY_NAME_BINDING = 'shop.currency_name';

    private const LOCALE_BINDING = 'shop.locale';

    /**
     * @return list<string>
     */
    protected static function publicUploadDiskColumns(): array
    {
        return ['logo'];
    }

    protected static function booted(): void
    {
        static::creating(function (Setting $setting): void {
            $setting->invoice_logo_type ??= InvoiceLogoType::Logo;
            $setting->invoice_design ??= InvoiceDesign::A4;
            $setting->barcode_type ??= BarcodeType::Single;
            $setting->low_stock_quantity ??= 0;
            $setting->currency ??= 'BDT';
            $setting->primary_color ??= PanelColor::Amber;
            $setting->locale ??= ShopLocale::English;
            $setting->last_purchase_bill_no ??= 0;
            $setting->last_invoice_no ??= 0;
        });

        static::saved(function (Setting $setting): void {
            if ($setting->wasChanged('currency')) {
                app()->forgetInstance(self::CURRENCY_NAME_BINDING);
            }

            if ($setting->wasChanged('locale')) {
                app()->forgetInstance(self::localeBinding($setting->tenant_id));
            }
        });
    }

    public static function currencyName(): string
    {
        if (app()->bound(self::CURRENCY_NAME_BINDING)) {
            return app(self::CURRENCY_NAME_BINDING);
        }

        $currency = 'BDT';

        if (static::currentTenantId() !== null) {
            $stored = static::query()->value('currency');
            $currency = filled($stored) ? (string) $stored : 'BDT';
        }

        app()->instance(self::CURRENCY_NAME_BINDING, $currency);

        return $currency;
    }

    public static function locale(): string
    {
        $binding = self::localeBinding(static::currentTenantId());

        if (app()->bound($binding)) {
            return app($binding);
        }

        $locale = ShopLocale::English->value;

        if (static::currentTenantId() !== null) {
            $stored = static::query()->toBase()->value('locale');
            $locale = ShopLocale::tryFrom(is_string($stored) ? $stored : '')?->value
                ?? ShopLocale::English->value;
        }

        app()->instance($binding, $locale);

        return $locale;
    }

    private static function localeBinding(mixed $tenantId): string
    {
        return self::LOCALE_BINDING.'.'.($tenantId ?? 'guest');
    }

    public static function allocatePurchaseBillNo(): int
    {
        return static::allocateDocumentNumber('last_purchase_bill_no', 'purchases', 'bill_no');
    }

    public static function allocateInvoiceNo(): int
    {
        return static::allocateDocumentNumber('last_invoice_no', 'orders', 'invoice_no');
    }

    private static function allocateDocumentNumber(string $column, string $table, string $numberColumn): int
    {
        $allocate = function () use ($column, $table, $numberColumn): int {
            $setting = static::query()->lockForUpdate()->first();

            if ($setting === null) {
                static::current();
                $setting = static::query()->lockForUpdate()->first();
            }

            $issued = (int) DB::table($table)
                ->when(
                    $setting->tenant_id !== null,
                    fn ($query) => $query->where('tenant_id', $setting->tenant_id),
                )
                ->max($numberColumn);

            $next = max((int) $setting->getAttribute($column), $issued) + 1;
            $setting->setAttribute($column, $next);
            $setting->save();

            return $next;
        };

        if (DB::transactionLevel() > 0) {
            return $allocate();
        }

        return DB::transaction($allocate);
    }

    /**
     * @return array<int, string>
     */
    public static function currentPrimaryPalette(): array
    {
        if (static::currentTenantId() === null) {
            return Color::Amber;
        }

        $setting = static::query()->first(['primary_color']);
        $stored = $setting?->getRawOriginal('primary_color');

        return PanelColor::tryFrom(is_string($stored) ? $stored : '')?->palette() ?? Color::Amber;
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
            'primary_color' => PanelColor::class,
            'locale' => ShopLocale::class,
            'sms_count' => 'integer',
            'last_purchase_bill_no' => 'integer',
            'last_invoice_no' => 'integer',
        ];
    }
}
