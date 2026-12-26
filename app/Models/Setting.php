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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    'has_variant',
    'has_imei',
])]
class Setting extends Model
{
    use BelongsToTenant;
    use PurgesPublicUpload;

    private const CURRENCY_NAME_BINDING = 'shop.currency_name';

    private const APPEARANCE_BINDING = 'shop.appearance';

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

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
            $setting->sms_count ??= 0;
            $setting->ai_credit ??= 0;
            $setting->has_variant ??= false;
            $setting->has_imei ??= false;
        });

        static::saved(function (Setting $setting): void {
            if ($setting->wasChanged('currency')) {
                app()->forgetInstance(self::CURRENCY_NAME_BINDING);
            }

            if ($setting->wasChanged('locale') || $setting->wasChanged('primary_color')) {
                app()->forgetInstance(self::appearanceBinding($setting->tenant_id));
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
        return static::appearance()['locale'];
    }

    public static function currentPanelColor(): PanelColor
    {
        if (static::currentTenantId() === null) {
            return PanelColor::Amber;
        }

        return PanelColor::from(static::appearance()['primary_color']);
    }

    /**
     * Locale and panel color for this shop, loaded together and reused for the rest of the request.
     *
     * @return array{locale: string, primary_color: string}
     */
    private static function appearance(): array
    {
        $tenantId = static::currentTenantId();
        $binding = self::appearanceBinding($tenantId);

        if (app()->bound($binding)) {
            return app($binding);
        }

        $appearance = [
            'locale' => ShopLocale::English->value,
            'primary_color' => PanelColor::Amber->value,
        ];

        if ($tenantId !== null) {
            $row = static::query()->toBase()->first(['locale', 'primary_color']);
            $storedLocale = is_object($row) ? ($row->locale ?? null) : null;
            $storedColor = is_object($row) ? ($row->primary_color ?? null) : null;

            $appearance['locale'] = ShopLocale::tryFrom(is_string($storedLocale) ? $storedLocale : '')?->value
                ?? ShopLocale::English->value;
            $appearance['primary_color'] = PanelColor::tryFrom(is_string($storedColor) ? $storedColor : '')?->value
                ?? PanelColor::Amber->value;
        }

        app()->instance($binding, $appearance);

        return $appearance;
    }

    private static function appearanceBinding(mixed $tenantId): string
    {
        return self::APPEARANCE_BINDING.'.'.($tenantId ?? 'guest');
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
        return static::currentPanelColor()->palette();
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
            'ai_credit' => 'integer',
            'last_purchase_bill_no' => 'integer',
            'last_invoice_no' => 'integer',
            'has_variant' => 'boolean',
            'has_imei' => 'boolean',
        ];
    }
}
