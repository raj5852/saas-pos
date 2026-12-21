<?php

namespace App\Services;

use App\Models\Damage;
use App\Models\Product;
use App\Models\ProductImei;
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
     *     imeis?: list<string>,
     * }  $attributes
     */
    public function record(Product $product, array $attributes): Damage
    {
        return DB::transaction(function () use ($product, $attributes): Damage {
            $imeis = [];

            if ($product->has_imei) {
                $imeis = $this->validatedDamageImeis($product, $attributes['imeis'] ?? null);
                $attributes['main_unit_qty'] = count($imeis);
                $attributes['sub_unit_qty'] = null;
                $attributes['main_sub_qty'] = count($imeis);
                $attributes['main_sub_qty_in_text'] = $this->quantityInText($product, count($imeis), 0);
            }

            unset($attributes['imeis']);

            $quantityInSubUnits = (int) $attributes['main_sub_qty'];

            $this->assertDamageWithinAvailableStock($product, $quantityInSubUnits);

            $allocations = $imeis === []
                ? $this->allocateDamageToPurchaseDetails($product, $quantityInSubUnits)
                : $this->allocateDamageToImeiBatches($imeis);

            $this->applyToInventory($product, $quantityInSubUnits);

            $damage = Damage::query()->create([
                ...$attributes,
                'purchase_detail_allocations' => $allocations === [] ? null : $allocations,
                'imeis' => $imeis === [] ? null : $imeis,
            ]);

            $this->markImeisDamaged($damage, $imeis);

            return $damage;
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

            $this->restoreDamagedImeis($damage);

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

    /**
     * @return list<string>
     */
    protected function validatedDamageImeis(Product $product, mixed $imeis): array
    {
        if (! is_array($imeis) || $imeis === []) {
            throw new RuntimeException('IMEI count must match quantity');
        }

        if (count($imeis) > ProductImei::MAX_PER_LINE) {
            throw new RuntimeException('A line can include at most 500 IMEIs');
        }

        $validated = [];
        $seen = [];

        foreach ($imeis as $imei) {
            if (! is_string($imei) && ! is_int($imei)) {
                throw new RuntimeException('Enter a valid IMEI');
            }

            $value = (string) $imei;

            if (! preg_match('/^\d{1,'.ProductImei::MAX_LENGTH.'}$/', $value)) {
                throw new RuntimeException('Enter a valid IMEI');
            }

            if (isset($seen[$value])) {
                throw new RuntimeException('This IMEI is already added');
            }

            $seen[$value] = true;
            $validated[] = $value;
        }

        $rows = collect();

        foreach (array_chunk($validated, ProductImei::MAX_PER_LINE) as $chunk) {
            $rows = $rows->merge(
                ProductImei::query()
                    ->whereIn('imei', $chunk)
                    ->lockForUpdate()
                    ->get(),
            );
        }

        $rows = $rows->keyBy('imei');

        foreach ($validated as $imei) {
            $row = $rows->get($imei);

            if ($row === null || (int) $row->product_id !== (int) $product->id || $row->is_sold || $row->damage_id !== null) {
                throw new RuntimeException('This IMEI is not in stock');
            }
        }

        return $validated;
    }

    /**
     * @param  list<string>  $imeis
     * @return list<array{purchase_detail_id: int, quantity: int}>
     */
    protected function allocateDamageToImeiBatches(array $imeis): array
    {
        $counts = [];

        $rows = ProductImei::query()
            ->whereIn('imei', $imeis)
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {
            $detailId = (int) $row->purchase_detail_id;
            $counts[$detailId] = ($counts[$detailId] ?? 0) + 1;
        }

        $allocations = [];

        foreach ($counts as $detailId => $quantity) {
            $detail = PurchaseDetail::query()
                ->whereKey($detailId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quantity > (int) $detail->available_main_sub_qty) {
                throw new RuntimeException('Damage quantity exceeds purchase batch stock.');
            }

            $detail->update([
                'available_main_sub_qty' => (int) $detail->available_main_sub_qty - $quantity,
                'damage_main_sub_qty' => (int) $detail->damage_main_sub_qty + $quantity,
            ]);

            $allocations[] = [
                'purchase_detail_id' => $detail->id,
                'quantity' => $quantity,
            ];
        }

        return $allocations;
    }

    /**
     * @param  list<string>  $imeis
     */
    protected function markImeisDamaged(Damage $damage, array $imeis): void
    {
        if ($imeis === []) {
            return;
        }

        $updated = 0;

        foreach (array_chunk($imeis, ProductImei::MAX_PER_LINE) as $chunk) {
            $updated += ProductImei::query()
                ->whereIn('imei', $chunk)
                ->where('is_sold', false)
                ->whereNull('damage_id')
                ->update(['damage_id' => $damage->id]);
        }

        if ($updated !== count($imeis)) {
            throw new RuntimeException('This IMEI is not in stock');
        }
    }

    protected function restoreDamagedImeis(Damage $damage): void
    {
        $imeis = $damage->imeis ?? [];

        if ($imeis === []) {
            return;
        }

        $held = ProductImei::query()
            ->where('damage_id', $damage->id)
            ->whereIn('imei', $imeis)
            ->lockForUpdate()
            ->count();

        if ($held !== count($imeis)) {
            throw new RuntimeException('Cannot delete damage; a damaged IMEI is no longer on this entry.');
        }

        ProductImei::query()
            ->where('damage_id', $damage->id)
            ->update(['damage_id' => null]);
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
