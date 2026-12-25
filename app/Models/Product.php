<?php

namespace App\Models;

use App\Enums\SupplierLedgerType;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\PurgesPublicUpload;
use App\Services\StockInTextConverter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use RuntimeException;

#[Fillable([
    'product_name',
    'product_code',
    'category_id',
    'brand_id',
    'unit_id',
    'sub_unit',
    'main_unit_name',
    'sub_unit_name',
    'unit_operator',
    'related_by_value',
    'sale_price',
    'sub_unit_sale_price',
    'purchase_cost',
    'product_details',
    'product_image',
    'has_variant',
    'has_imei',
])]
class Product extends Model
{
    public const PRODUCT_CODE_LENGTH = 10;

    public const MAX_PER_TENANT = 5000;

    use BelongsToTenant;
    use PurgesPublicUpload;

    /**
     * @return list<string>
     */
    protected static function publicUploadDiskColumns(): array
    {
        return ['product_image'];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function subUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'sub_unit');
    }

    /**
     * @return HasOne<ProductInventory, $this>
     */
    public function inventory(): HasOne
    {
        return $this->hasOne(ProductInventory::class);
    }

    /**
     * @return HasMany<Damage, $this>
     */
    public function damages(): HasMany
    {
        return $this->hasMany(Damage::class);
    }

    /**
     * @return HasMany<OrderDetail, $this>
     */
    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    /**
     * @return HasMany<ReturnListProduct, $this>
     */
    public function returnListProducts(): HasMany
    {
        return $this->hasMany(ReturnListProduct::class);
    }

    /**
     * @return HasMany<ProductImei, $this>
     */
    public function imeis(): HasMany
    {
        return $this->hasMany(ProductImei::class);
    }

    /**
     * @param  null|callable(Builder<Order>): void  $orderDateConstraint
     */
    public static function withSoldAndReturnSums(Builder $query, ?callable $orderDateConstraint = null): Builder
    {
        $orderDetailsInRange = function (Builder $detailQuery) use ($orderDateConstraint): void {
            if ($orderDateConstraint === null) {
                return;
            }

            $detailQuery->whereHas('order', $orderDateConstraint);
        };

        $returnsInRange = function (Builder $returnLineQuery) use ($orderDateConstraint): void {
            if ($orderDateConstraint === null) {
                return;
            }

            $returnLineQuery->whereHas('returnList.order', $orderDateConstraint);
        };

        return $query
            ->withSum(['orderDetails as gross_sold_quantity' => $orderDetailsInRange], 'main_sub_qty')
            ->withSum(['orderDetails as gross_sale_amount' => $orderDetailsInRange], 'net_amount')
            ->withSum(['returnListProducts as returned_quantity' => $returnsInRange], 'main_sub_unit')
            ->withSum(['returnListProducts as returned_amount' => $returnsInRange], 'amount');
    }

    public function netSoldQuantity(): float
    {
        return max(0, round((float) ($this->gross_sold_quantity ?? 0) - (float) ($this->returned_quantity ?? 0), 2));
    }

    public function netSaleAmount(): float
    {
        return max(0, round((float) ($this->gross_sale_amount ?? 0) - (float) ($this->returned_amount ?? 0), 2));
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function orderByNetSoldQuantity(Builder $query, string $direction = 'desc'): Builder
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderByRaw(
            '(COALESCE(gross_sold_quantity, 0) - COALESCE(returned_quantity, 0)) '.$direction,
        );
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function orderByNetSaleAmount(Builder $query, string $direction = 'desc'): Builder
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderByRaw(
            '(COALESCE(gross_sale_amount, 0) - COALESCE(returned_amount, 0)) '.$direction,
        );
    }

    /**
     * @return HasMany<PurchaseDetail, $this>
     */
    public function purchaseDetails(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    public function deleteRefusal(): ?string
    {
        if ($this->damages()->exists()) {
            return 'Cannot delete: this product has damage records.';
        }

        if ($this->orderDetails()->exists()) {
            return 'Cannot delete: this product has sale records.';
        }

        if ($this->purchaseDetails()->exists()) {
            return 'Cannot delete: this product has purchase records.';
        }

        return null;
    }

    public function hasSubUnitStock(): bool
    {
        return filled($this->sub_unit_name)
            && filled($this->related_by_value);
    }

    public function convertMainQuantityToSubUnits(int $mainQuantity): int
    {
        if (! $this->hasSubUnitStock()) {
            return $mainQuantity;
        }

        return $mainQuantity * (int) $this->related_by_value;
    }

    public function subUnitPriceFromMain(float $mainUnitPrice): ?float
    {
        if (! $this->hasSubUnitStock()) {
            return null;
        }

        return $mainUnitPrice / (int) $this->related_by_value;
    }

    public function resolvedSubUnitSalePrice(): ?float
    {
        if (! $this->hasSubUnitStock()) {
            return null;
        }

        if ($this->sub_unit_sale_price !== null) {
            return (float) $this->sub_unit_sale_price;
        }

        return $this->subUnitPriceFromMain((float) $this->sale_price);
    }

    public static function hasReachedLimit(): bool
    {
        return static::query()->count() >= self::MAX_PER_TENANT;
    }

    public static function generateProductCode(?int $tenantId = null): string
    {
        $tenantId ??= Auth::user()?->tenant_id;
        $length = self::PRODUCT_CODE_LENGTH;
        $maxValue = (10 ** $length) - 1;

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $code = str_pad((string) random_int(0, $maxValue), $length, '0', STR_PAD_LEFT);

            $query = static::query()->where('product_code', $code);

            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }

            if (! $query->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Unable to generate a unique product code.');
    }

    public static function calculateSubUnitSalePrice(float $mainSalePrice, ?int $relatedByValue): ?float
    {
        if (blank($relatedByValue)) {
            return null;
        }

        return round($mainSalePrice / $relatedByValue, 2);
    }

    public function addPurchasedStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();
        $purchased = (int) $inventory->purchased + $quantityInSubUnits;
        $available = (int) $inventory->available_stock + $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);

        $inventory->update([
            'purchased' => $purchased,
            'purchased_in_text' => $converter->fromAvailableStock(
                $purchased,
                $this->main_unit_name,
                $this->sub_unit_name,
                $this->related_by_value !== null ? (int) $this->related_by_value : null,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $this->related_by_value !== null ? (int) $this->related_by_value : null,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    /**
     * @return array{allocations: list<array{purchase_detail_id: int, quantity: int, purchase_rate: float}>, cost: float}
     */
    public function allocateSoldStock(int $quantityInSubUnits): array
    {
        if ($quantityInSubUnits < 1) {
            throw new RuntimeException('Sale quantity exceeds available stock.');
        }

        $details = PurchaseDetail::query()
            ->where('purchase_details.product_id', $this->id)
            ->where('purchase_details.available_main_sub_qty', '>', 0)
            ->join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
            ->orderBy('purchases.date')
            ->orderBy('purchases.id')
            ->orderBy('purchase_details.id')
            ->select('purchase_details.*')
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            return [
                'allocations' => [],
                'cost' => $this->inventoryValueFromMainUnitPrice((float) $this->purchase_cost, $quantityInSubUnits),
            ];
        }

        $remaining = $quantityInSubUnits;
        $allocations = [];
        $cost = 0.0;

        foreach ($details as $detail) {
            if ($remaining <= 0) {
                break;
            }

            $available = (int) $detail->available_main_sub_qty;
            $take = min($remaining, $available);

            if ($take < 1) {
                continue;
            }

            $detail->update([
                'available_main_sub_qty' => $available - $take,
                'sold_main_sub_qty' => (int) $detail->sold_main_sub_qty + $take,
            ]);

            $rate = round((float) $detail->purchase_rate, 2);
            $allocations[] = [
                'purchase_detail_id' => $detail->id,
                'quantity' => $take,
                'purchase_rate' => $rate,
            ];
            $cost += $this->inventoryValueFromMainUnitPrice($rate, $take);
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new RuntimeException('Sale quantity exceeds purchase batch stock.');
        }

        return [
            'allocations' => $allocations,
            'cost' => round($cost, 2),
        ];
    }

    public function recordSoldStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > (int) $inventory->available_stock) {
            throw new RuntimeException('Sale quantity exceeds available stock.');
        }

        $sold = (int) $inventory->sold + $quantityInSubUnits;
        $available = (int) $inventory->available_stock - $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);
        $factor = $this->related_by_value !== null ? (int) $this->related_by_value : null;

        $inventory->update([
            'sold' => $sold,
            'sold_in_text' => $converter->fromAvailableStock(
                $sold,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    public function restoreSoldStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > (int) $inventory->sold) {
            throw new RuntimeException('Void quantity exceeds the sold quantity.');
        }

        $sold = (int) $inventory->sold - $quantityInSubUnits;
        $available = (int) $inventory->available_stock + $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);
        $factor = $this->related_by_value !== null ? (int) $this->related_by_value : null;

        $inventory->update([
            'sold' => $sold,
            'sold_in_text' => $converter->fromAvailableStock(
                $sold,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    public function recordReturnedStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > (int) $inventory->sold) {
            throw new RuntimeException('Return quantity exceeds the sold quantity.');
        }

        $sold = (int) $inventory->sold - $quantityInSubUnits;
        $available = (int) $inventory->available_stock + $quantityInSubUnits;
        $returned = (int) $inventory->returned + $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);
        $factor = $this->related_by_value !== null ? (int) $this->related_by_value : null;

        $inventory->update([
            'sold' => $sold,
            'sold_in_text' => $converter->fromAvailableStock(
                $sold,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'returned' => $returned,
            'returned_in_text' => $converter->fromAvailableStock(
                $returned,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    /**
     * @return array{cost: float, allocations: list<array{purchase_detail_id: int, quantity: int, purchase_rate?: float}>}
     */
    public function restoreSoldBatches(OrderDetail $detail, int $quantityInSubUnits): array
    {
        $allocations = $detail->purchase_detail_allocations ?? [];

        if ($allocations === []) {
            return [
                'cost' => $this->inventoryValueFromMainUnitPrice((float) $this->purchase_cost, $quantityInSubUnits),
                'allocations' => [],
            ];
        }

        $remaining = $quantityInSubUnits;
        $cost = 0.0;
        $taken = [];

        for ($index = count($allocations) - 1; $index >= 0; $index--) {
            if ($remaining < 1) {
                break;
            }

            $slice = $allocations[$index];

            $sliceQuantity = (int) ($slice['quantity'] ?? 0);
            $take = min($remaining, $sliceQuantity);

            if ($take < 1) {
                continue;
            }

            $purchaseDetail = PurchaseDetail::query()
                ->whereKey($slice['purchase_detail_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $purchaseDetail->update([
                'available_main_sub_qty' => (int) $purchaseDetail->available_main_sub_qty + $take,
                'sold_main_sub_qty' => max(0, (int) $purchaseDetail->sold_main_sub_qty - $take),
            ]);

            $rate = $this->storedSliceRate($slice, (float) $purchaseDetail->purchase_rate);
            $cost += $this->inventoryValueFromMainUnitPrice($rate, $take);
            $takenSlice = [
                'purchase_detail_id' => $purchaseDetail->id,
                'quantity' => $take,
            ];

            if (is_numeric($slice['purchase_rate'] ?? null)) {
                $takenSlice['purchase_rate'] = $rate;
            }

            $taken[] = $takenSlice;
            $allocations[$index]['quantity'] = $sliceQuantity - $take;
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new RuntimeException('Return quantity exceeds sold batch stock.');
        }

        $remainingAllocations = array_values(array_filter(
            $allocations,
            fn (array $slice): bool => (int) ($slice['quantity'] ?? 0) > 0,
        ));

        $detail->update([
            'purchase_detail_allocations' => $remainingAllocations === [] ? null : $remainingAllocations,
        ]);

        return [
            'cost' => round($cost, 2),
            'allocations' => $taken,
        ];
    }

    /**
     * @param  list<array{purchase_detail_id: int, quantity: int, purchase_rate?: float}>  $allocations
     */
    public function undoReturnedBatches(OrderDetail $detail, array $allocations): float
    {
        $cost = 0.0;

        foreach ($allocations as $slice) {
            $take = (int) ($slice['quantity'] ?? 0);

            if ($take < 1) {
                continue;
            }

            $purchaseDetail = PurchaseDetail::query()
                ->whereKey($slice['purchase_detail_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($take > (int) $purchaseDetail->available_main_sub_qty) {
                throw new RuntimeException('Cannot delete: returned stock has been sold.');
            }

            $purchaseDetail->update([
                'available_main_sub_qty' => (int) $purchaseDetail->available_main_sub_qty - $take,
                'sold_main_sub_qty' => (int) $purchaseDetail->sold_main_sub_qty + $take,
            ]);

            $cost += $this->inventoryValueFromMainUnitPrice(
                $this->storedSliceRate($slice, (float) $purchaseDetail->purchase_rate),
                $take,
            );
        }

        $merged = [];

        foreach ([...($detail->purchase_detail_allocations ?? []), ...$allocations] as $slice) {
            $this->absorbAllocationSlice($merged, $slice);
        }

        $ids = array_values(array_unique(array_map(
            fn (array $slice): int => $slice['purchase_detail_id'],
            $merged,
        )));
        $orderedIds = PurchaseDetail::query()
            ->whereIn('purchase_details.id', $ids)
            ->join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
            ->orderBy('purchases.date')
            ->orderBy('purchases.id')
            ->orderBy('purchase_details.id')
            ->pluck('purchase_details.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        foreach ($ids as $id) {
            if (! in_array($id, $orderedIds, true)) {
                $orderedIds[] = $id;
            }
        }

        $rank = array_flip($orderedIds);
        $position = 0;
        $indexed = [];

        foreach ($merged as $slice) {
            $indexed[] = ['slice' => $slice, 'position' => $position];
            $position++;
        }

        usort($indexed, function (array $left, array $right) use ($rank): int {
            $leftRank = $rank[$left['slice']['purchase_detail_id']] ?? PHP_INT_MAX;
            $rightRank = $rank[$right['slice']['purchase_detail_id']] ?? PHP_INT_MAX;

            if ($leftRank !== $rightRank) {
                return $leftRank <=> $rightRank;
            }

            return $left['position'] <=> $right['position'];
        });

        $restored = array_map(
            fn (array $row): array => $row['slice'],
            $indexed,
        );

        $detail->update([
            'purchase_detail_allocations' => $restored === [] ? null : $restored,
        ]);

        return round($cost, 2);
    }

    /**
     * @param  array<string, mixed>  $slice
     */
    private function storedSliceRate(array $slice, float $currentRate): float
    {
        $rate = $slice['purchase_rate'] ?? null;

        if (is_numeric($rate)) {
            return round((float) $rate, 2);
        }

        return round($currentRate, 2);
    }

    /**
     * @param  array<string, array{purchase_detail_id: int, quantity: int, purchase_rate?: float}>  $merged
     * @param  array<string, mixed>  $slice
     */
    private function absorbAllocationSlice(array &$merged, array $slice): void
    {
        $id = (int) ($slice['purchase_detail_id'] ?? 0);
        $quantity = (int) ($slice['quantity'] ?? 0);

        if ($id < 1 || $quantity < 1) {
            return;
        }

        $rate = $slice['purchase_rate'] ?? null;
        $hasRate = is_numeric($rate);
        $key = $id.'|'.($hasRate ? number_format(round((float) $rate, 2), 2, '.', '') : '');

        if (isset($merged[$key])) {
            $merged[$key]['quantity'] += $quantity;

            return;
        }

        $entry = [
            'purchase_detail_id' => $id,
            'quantity' => $quantity,
        ];

        if ($hasRate) {
            $entry['purchase_rate'] = round((float) $rate, 2);
        }

        $merged[$key] = $entry;
    }

    public function undoReturnedStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > (int) $inventory->available_stock || $quantityInSubUnits > (int) $inventory->returned) {
            throw new RuntimeException('Cannot delete: returned stock has been sold.');
        }

        $sold = (int) $inventory->sold + $quantityInSubUnits;
        $available = (int) $inventory->available_stock - $quantityInSubUnits;
        $returned = (int) $inventory->returned - $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);
        $factor = $this->related_by_value !== null ? (int) $this->related_by_value : null;

        $inventory->update([
            'sold' => $sold,
            'sold_in_text' => $converter->fromAvailableStock(
                $sold,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'returned' => $returned,
            'returned_in_text' => $converter->fromAvailableStock(
                $returned,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $factor,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    public function removePurchasedStock(int $quantityInSubUnits): void
    {
        if ($quantityInSubUnits < 1) {
            return;
        }

        $inventory = $this->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > (int) $inventory->available_stock) {
            throw new RuntimeException('Cannot remove more stock than is available.');
        }

        $purchased = (int) $inventory->purchased - $quantityInSubUnits;
        $available = (int) $inventory->available_stock - $quantityInSubUnits;
        $converter = app(StockInTextConverter::class);

        $inventory->update([
            'purchased' => $purchased,
            'purchased_in_text' => $converter->fromAvailableStock(
                $purchased,
                $this->main_unit_name,
                $this->sub_unit_name,
                $this->related_by_value !== null ? (int) $this->related_by_value : null,
            ),
            'available_stock' => $available,
            'available_stock_in_text' => $converter->fromAvailableStock(
                $available,
                $this->main_unit_name,
                $this->sub_unit_name,
                $this->related_by_value !== null ? (int) $this->related_by_value : null,
            ),
            'sale_value' => $this->inventoryValueFromMainUnitPrice((float) $this->sale_price, $available),
            'purchase_value' => $this->remainingPurchaseValue($available),
        ]);
    }

    public function remainingPurchaseValue(int $availableStock): float
    {
        $details = PurchaseDetail::query()
            ->where('product_id', $this->id)
            ->get(['purchase_rate', 'available_main_sub_qty']);

        if ($details->isEmpty()) {
            return $this->inventoryValueFromMainUnitPrice((float) $this->purchase_cost, $availableStock);
        }

        $total = 0.0;

        foreach ($details as $detail) {
            $quantity = (int) $detail->available_main_sub_qty;

            if ($quantity < 1) {
                continue;
            }

            $total += $this->inventoryValueFromMainUnitPrice((float) $detail->purchase_rate, $quantity);
        }

        return round($total, 2);
    }

    public function inventoryValueFromMainUnitPrice(float $mainUnitPrice, int $stockQuantity): float
    {
        if (! $this->hasSubUnitStock()) {
            return round($stockQuantity * $mainUnitPrice, 2);
        }

        $factor = (int) $this->related_by_value;

        return round(($stockQuantity * $mainUnitPrice) / $factor, 2);
    }

    /**
     * @return array<string, float|int|string>
     */
    public function openingInventoryAttributes(int $mainOpening, int $subOpening): array
    {
        $converter = app(StockInTextConverter::class);

        $availableStock = $this->hasSubUnitStock()
            ? $this->convertMainQuantityToSubUnits($mainOpening) + $subOpening
            : $mainOpening;

        $stockInText = $converter->fromAvailableStock(
            $availableStock,
            $this->main_unit_name,
            $this->sub_unit_name,
            $this->related_by_value,
        );

        $mainSalePrice = (float) $this->sale_price;
        $mainPurchaseCost = (float) $this->purchase_cost;

        $saleValue = $this->inventoryValueFromMainUnitPrice($mainSalePrice, $availableStock);
        $purchaseValue = $this->inventoryValueFromMainUnitPrice($mainPurchaseCost, $availableStock);

        $zeroText = '0 '.$this->main_unit_name;

        if ($this->hasSubUnitStock()) {
            $zeroText = $zeroText.' 0 '.$this->sub_unit_name;
        }

        $hasOpeningStock = $availableStock > 0;

        return [
            'purchased' => $hasOpeningStock ? $availableStock : 0,
            'purchased_in_text' => $hasOpeningStock ? $stockInText : $zeroText,
            'sold' => 0,
            'sold_in_text' => $zeroText,
            'damaged' => 0,
            'damaged_in_text' => $zeroText,
            'returned' => 0,
            'returned_in_text' => $zeroText,
            'available_stock' => $availableStock,
            'available_stock_in_text' => $stockInText,
            'sale_value' => $saleValue,
            'purchase_value' => $purchaseValue,
        ];
    }

    public function recordOpeningStockPurchase(int $mainOpening, int $subOpening): ?Purchase
    {
        $converter = app(StockInTextConverter::class);

        $availableStock = $this->hasSubUnitStock()
            ? $this->convertMainQuantityToSubUnits($mainOpening) + $subOpening
            : $mainOpening;

        if ($availableStock <= 0) {
            return null;
        }

        $supplier = Supplier::query()
            ->default()
            ->firstOrFail();

        $lineTotal = $this->inventoryValueFromMainUnitPrice((float) $this->purchase_cost, $availableStock);

        $qtyInText = $converter->fromAvailableStock(
            $availableStock,
            $this->main_unit_name,
            $this->sub_unit_name,
            $this->related_by_value,
        );

        $date = now()->toDateString();

        $purchase = Purchase::query()->create([
            'date' => $date,
            'supplier_id' => $supplier->id,
            'bill_no' => Purchase::nextBillNo(),
            'payable' => $lineTotal,
            'paid' => $lineTotal,
            'due' => 0,
            'is_opening' => true,
        ]);

        PurchaseDetail::query()->create([
            'purchase_id' => $purchase->id,
            'product_id' => $this->id,
            'quantity_in_sub_units' => $availableStock,
            'qty_in_text' => $qtyInText,
            'purchase_rate' => $this->purchase_cost,
            'net_purchase_rate' => $lineTotal,
        ]);

        if ($lineTotal > 0) {
            $supplier->ledgers()->create([
                'date' => $date,
                'type' => SupplierLedgerType::Purchase,
                'debit' => 0,
                'credit' => $lineTotal,
                'ledgerable_type' => $purchase->getMorphClass(),
                'ledgerable_id' => $purchase->id,
            ]);

            $supplier->ledgers()->create([
                'date' => $date,
                'type' => SupplierLedgerType::Payment,
                'debit' => $lineTotal,
                'credit' => 0,
                'ledgerable_type' => $purchase->getMorphClass(),
                'ledgerable_id' => $purchase->id,
            ]);
        }

        $this->inventory()->first()?->update([
            'purchase_value' => $this->remainingPurchaseValue(
                (int) $this->inventory()->value('available_stock'),
            ),
        ]);

        return $purchase;
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function containing(Builder $query, string $column, ?string $term): void
    {
        if (! in_array($column, ['product_code', 'product_name', 'product_details'], true)) {
            throw new InvalidArgumentException("Unsupported product filter column [{$column}].");
        }

        if (blank($term)) {
            return;
        }

        $escaped = addcslashes(trim($term), '\\%_');
        $wrapped = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($column));

        $query->whereRaw($wrapped.' like ? escape ?', ['%'.$escaped.'%', '\\']);
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (blank($product->product_code)) {
                $product->product_code = static::generateProductCode($product->tenant_id);
            }

            $product->has_variant ??= false;
            $product->has_imei ??= false;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'related_by_value' => 'integer',
            'sale_price' => 'decimal:2',
            'sub_unit_sale_price' => 'decimal:2',
            'purchase_cost' => 'decimal:2',
            'has_variant' => 'boolean',
            'has_imei' => 'boolean',
        ];
    }
}
