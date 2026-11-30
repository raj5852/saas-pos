<?php

namespace App\Services;

use App\Models\Damage;
use App\Models\Product;
use App\Models\ProductInventory;
use App\Models\PurchaseDetail;
use Illuminate\Support\Collection;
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
            $quantityInSubUnits = (int) $attributes['main_sub_qty'];

            $this->assertDamageWithinAvailableStock($product, $quantityInSubUnits);

            $allocations = $this->allocateDamageToPurchaseDetails($product, $quantityInSubUnits);

            $this->applyToInventory($product, $quantityInSubUnits);

            return Damage::query()->create([
                ...$attributes,
                'purchase_detail_allocations' => $allocations === [] ? null : $allocations,
            ]);
        });
    }

    public function deleteRecord(Damage $damage): bool
    {
        return DB::transaction(function () use ($damage): bool {
            $product = Product::query()->whereKey($damage->product_id)->firstOrFail();

            $allocations = $damage->purchase_detail_allocations ?? [];

            if ($allocations !== []) {
                $this->reversePurchaseDetailAllocations($allocations);
            }

            $this->reverseFromInventory($product, (int) $damage->main_sub_qty);

            return $damage->delete();
        });
    }

    /**
     * @return list<array{purchase_detail_id: int, quantity: int}>
     */
    protected function allocateDamageToPurchaseDetails(Product $product, int $quantityInSubUnits): array
    {
        /** @var Collection<int, PurchaseDetail> $details */
        $details = PurchaseDetail::query()
            ->where('purchase_details.product_id', $product->id)
            ->where('purchase_details.available_main_sub_qty', '>', 0)
            ->join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
            ->orderBy('purchases.date')
            ->orderBy('purchases.id')
            ->orderBy('purchase_details.id')
            ->select('purchase_details.*')
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            return [];
        }

        $remaining = $quantityInSubUnits;
        $allocations = [];

        foreach ($details as $detail) {
            if ($remaining <= 0) {
                break;
            }

            $available = (int) $detail->available_main_sub_qty;
            $take = min($remaining, $available);

            if ($take <= 0) {
                continue;
            }

            $detail->update([
                'available_main_sub_qty' => $available - $take,
                'damage_main_sub_qty' => (int) $detail->damage_main_sub_qty + $take,
            ]);

            $allocations[] = [
                'purchase_detail_id' => $detail->id,
                'quantity' => $take,
            ];

            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new RuntimeException('Damage quantity exceeds purchase batch stock.');
        }

        return $allocations;
    }

    /**
     * @param  list<array{purchase_detail_id: int, quantity: int}>  $allocations
     */
    protected function reversePurchaseDetailAllocations(array $allocations): void
    {
        foreach ($allocations as $allocation) {
            $quantity = (int) $allocation['quantity'];
            $detail = PurchaseDetail::query()
                ->whereKey((int) $allocation['purchase_detail_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($quantity > (int) $detail->damage_main_sub_qty) {
                throw new RuntimeException('Cannot delete damage; purchase batch damaged stock is less than this entry.');
            }

            $detail->update([
                'available_main_sub_qty' => (int) $detail->available_main_sub_qty + $quantity,
                'damage_main_sub_qty' => (int) $detail->damage_main_sub_qty - $quantity,
            ]);
        }
    }

    protected function assertDamageWithinAvailableStock(Product $product, int $quantityInSubUnits): void
    {
        $inventory = $product->inventory()->lockForUpdate()->firstOrFail();

        if ($quantityInSubUnits > $inventory->available_stock) {
            throw new RuntimeException('Damage quantity exceeds available stock.');
        }
    }

    protected function applyToInventory(Product $product, int $quantityInSubUnits): void
    {
        $inventory = $product->inventory()->lockForUpdate()->firstOrFail();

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

        $inventory->update([
            'available_stock' => $newAvailable,
            'available_stock_in_text' => $availableInText,
            'damaged' => $newDamaged,
            'damaged_in_text' => $damagedInText,
            'sale_value' => $product->inventoryValueFromMainUnitPrice((float) $product->sale_price, $newAvailable),
            'purchase_value' => $product->remainingPurchaseValue($newAvailable),
        ]);
    }
}
