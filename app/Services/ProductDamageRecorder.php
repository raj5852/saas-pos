<?php

namespace App\Services;

use App\Models\Damage;
use App\Models\Product;
use App\Models\ProductInventory;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductDamageRecorder
{
    public function __construct(
        private StockInTextConverter $stockInTextConverter,
    ) {}

    public function quantityFromUnits(Product $product, int $mainUnitQty, int $subUnitQty): int
    {
        if (! $product->hasSubUnitStock()) {
            return $mainUnitQty;
        }

        return $product->convertMainQuantityToSubUnits($mainUnitQty) + $subUnitQty;
    }

    public function quantityInText(Product $product, int $mainUnitQty, int $subUnitQty): string
    {
        if (! $product->hasSubUnitStock()) {
            return $this->stockInTextConverter->fromMainUnitOnly($mainUnitQty, $product->main_unit_name);
        }

        return $this->stockInTextConverter->fromMainAndSubQuantities(
            $mainUnitQty,
            $subUnitQty,
            (int) $product->related_by_value,
            $product->main_unit_name,
            (string) $product->sub_unit_name,
        );
    }

    /**
     * @param  array{
     *     product_id: int,
     *     main_unit_qty: int,
     *     sub_unit_qty: ?int,
     *     main_sub_qty: int,
     *     main_sub_qty_in_text: string,
     *     date: string,
     *     note: ?string,
     * }  $attributes
     */
    public function record(Product $product, array $attributes): Damage
    {
        return DB::transaction(function () use ($product, $attributes): Damage {
            $damage = Damage::query()->create($attributes);

            $this->applyToInventory($product, (int) $damage->main_sub_qty);

            return $damage;
        });
    }

    public function deleteRecord(Damage $damage): bool
    {
        return DB::transaction(function () use ($damage): bool {
            $product = Product::query()->whereKey($damage->product_id)->firstOrFail();

            $this->reverseFromInventory($product, (int) $damage->main_sub_qty);

            return $damage->delete();
        });
    }

    protected function applyToInventory(Product $product, int $quantityInSubUnits): void
    {
        $inventory = $product->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > $inventory->available_stock) {
            throw new RuntimeException('Damage quantity exceeds available stock.');
        }

        $newAvailable = $inventory->available_stock - $quantityInSubUnits;
        $newDamaged = $inventory->damaged + $quantityInSubUnits;

        $this->updateInventoryStock($product, $inventory, $newAvailable, $newDamaged);
    }

    protected function reverseFromInventory(Product $product, int $quantityInSubUnits): void
    {
        $inventory = $product->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > $inventory->damaged) {
            throw new RuntimeException('Cannot delete damage; recorded damaged stock is less than this entry.');
        }

        $newAvailable = $inventory->available_stock + $quantityInSubUnits;
        $newDamaged = $inventory->damaged - $quantityInSubUnits;

        $this->updateInventoryStock($product, $inventory, $newAvailable, $newDamaged);
    }

    protected function updateInventoryStock(
        Product $product,
        ProductInventory $inventory,
        int $newAvailable,
        int $newDamaged,
    ): void {
        $availableInText = $this->stockInTextConverter->fromAvailableStock(
            $newAvailable,
            $product->main_unit_name,
            $product->sub_unit_name,
            $product->related_by_value,
        );

        $damagedInText = $this->stockInTextConverter->fromAvailableStock(
            $newDamaged,
            $product->main_unit_name,
            $product->sub_unit_name,
            $product->related_by_value,
        );

        $mainSalePrice = (float) $product->sale_price;
        $mainPurchaseCost = (float) $product->purchase_cost;

        $inventory->update([
            'available_stock' => $newAvailable,
            'available_stock_in_text' => $availableInText,
            'damaged' => $newDamaged,
            'damaged_in_text' => $damagedInText,
            'sale_value' => $product->inventoryValueFromMainUnitPrice($mainSalePrice, $newAvailable),
            'purchase_value' => $product->inventoryValueFromMainUnitPrice($mainPurchaseCost, $newAvailable),
        ]);
    }
}
