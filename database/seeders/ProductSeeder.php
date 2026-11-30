<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductInventory;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\SupplierLedger;
use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $pieces = Unit::query()
            ->where('tenant_id', $tenantId)
            ->where('unit_name', 'Pices')
            ->firstOrFail();

        $dozen = Unit::query()
            ->where('tenant_id', $tenantId)
            ->where('unit_name', 'Dozon')
            ->firstOrFail();

        $kg = Unit::query()
            ->where('tenant_id', $tenantId)
            ->where('unit_name', 'kg')
            ->firstOrFail();

        $box = Unit::query()
            ->where('tenant_id', $tenantId)
            ->where('unit_name', 'Box')
            ->firstOrFail();

        $categories = Category::query()
            ->where('tenant_id', $tenantId)
            ->pluck('id', 'name');

        $brands = Brand::query()
            ->where('tenant_id', $tenantId)
            ->pluck('id', 'name');

        $catalog = [
            ['name' => 'Basmati Rice 5kg', 'category' => 'Grocery', 'brand' => 'Pran', 'unit' => 'dozen', 'sale' => 650, 'cost' => 520, 'main' => 4, 'sub' => 0],
            ['name' => 'Mineral Water 500ml', 'category' => 'Beverages', 'brand' => 'Nestle', 'unit' => 'dozen', 'sale' => 480, 'cost' => 360, 'main' => 10, 'sub' => 6],
            ['name' => 'Potato Chips Classic', 'category' => 'Snacks', 'brand' => 'Pran', 'unit' => 'dozen', 'sale' => 360, 'cost' => 270, 'main' => 8, 'sub' => 4],
            ['name' => 'Chocolate Bar', 'category' => 'Snacks', 'brand' => 'Nestle', 'unit' => 'dozen', 'sale' => 720, 'cost' => 580, 'main' => 5, 'sub' => 8],
            ['name' => 'Laundry Detergent 1kg', 'category' => 'Household', 'brand' => 'Unilever', 'unit' => 'kg', 'sale' => 320, 'cost' => 240, 'main' => 25, 'sub' => 0],
            ['name' => 'Shampoo 200ml', 'category' => 'Personal Care', 'brand' => 'Unilever', 'unit' => 'dozen', 'sale' => 540, 'cost' => 410, 'main' => 6, 'sub' => 0],
            ['name' => 'Milk Powder 400g', 'category' => 'Grocery', 'brand' => 'Nestle', 'unit' => 'box', 'sale' => 450, 'cost' => 365, 'main' => 18, 'sub' => 0],
            ['name' => 'Orange Juice 1L', 'category' => 'Beverages', 'brand' => 'Pran', 'unit' => 'dozen', 'sale' => 600, 'cost' => 470, 'main' => 3, 'sub' => 5],
            ['name' => 'Biscuit Cream Sandwich', 'category' => 'Snacks', 'brand' => 'Pran', 'unit' => 'dozen', 'sale' => 300, 'cost' => 220, 'main' => 12, 'sub' => 0],
            ['name' => 'Hand Wash 250ml', 'category' => 'Personal Care', 'brand' => 'Unilever', 'unit' => 'dozen', 'sale' => 420, 'cost' => 310, 'main' => 7, 'sub' => 2],
            ['name' => 'Dish Cleaner 500ml', 'category' => 'Household', 'brand' => 'Unilever', 'unit' => 'kg', 'sale' => 180, 'cost' => 135, 'main' => 40, 'sub' => 0],
            ['name' => 'Mango Pickle 500g', 'category' => 'Grocery', 'brand' => 'Aarong', 'unit' => 'box', 'sale' => 280, 'cost' => 210, 'main' => 14, 'sub' => 0],
            ['name' => 'Energy Drink 250ml', 'category' => 'Beverages', 'brand' => 'Pran', 'unit' => 'dozen', 'sale' => 960, 'cost' => 720, 'main' => 2, 'sub' => 0],
            ['name' => 'Instant Noodles', 'category' => 'Grocery', 'brand' => 'Nestle', 'unit' => 'dozen', 'sale' => 240, 'cost' => 175, 'main' => 15, 'sub' => 0],
            ['name' => 'Toothpaste 100g', 'category' => 'Personal Care', 'brand' => 'Unilever', 'unit' => 'dozen', 'sale' => 380, 'cost' => 290, 'main' => 9, 'sub' => 3],
        ];

        foreach ($catalog as $item) {
            DB::transaction(function () use ($item, $tenantId, $categories, $brands, $dozen, $pieces, $kg, $box): void {
                $unitConfig = match ($item['unit']) {
                    'dozen' => [
                        'unit_id' => $dozen->id,
                        'sub_unit' => $pieces->id,
                        'main_unit_name' => $dozen->unit_name,
                        'sub_unit_name' => $pieces->unit_name,
                        'unit_operator' => $dozen->operator,
                        'related_by_value' => $dozen->related_by_value,
                    ],
                    'kg' => [
                        'unit_id' => $kg->id,
                        'sub_unit' => null,
                        'main_unit_name' => $kg->unit_name,
                        'sub_unit_name' => null,
                        'unit_operator' => null,
                        'related_by_value' => null,
                    ],
                    default => [
                        'unit_id' => $box->id,
                        'sub_unit' => null,
                        'main_unit_name' => $box->unit_name,
                        'sub_unit_name' => null,
                        'unit_operator' => null,
                        'related_by_value' => null,
                    ],
                };

                $salePrice = (float) $item['sale'];
                $subUnitSalePrice = filled($unitConfig['sub_unit'] ?? null)
                    ? Product::calculateSubUnitSalePrice($salePrice, $unitConfig['related_by_value'])
                    : null;

                /** @var Product $product */
                $product = new Product([
                    'product_name' => $item['name'],
                    'product_code' => Product::generateProductCode($tenantId),
                    'category_id' => $categories[$item['category']],
                    'brand_id' => $brands[$item['brand']] ?? null,
                    'sale_price' => $salePrice,
                    'purchase_cost' => (float) $item['cost'],
                    'sub_unit_sale_price' => $subUnitSalePrice,
                    'product_details' => fake()->optional(0.4)->sentence(),
                    ...$unitConfig,
                ]);
                $product->tenant_id = $tenantId;
                $product->save();

                $mainOpening = (int) $item['main'];
                $subOpening = (int) $item['sub'];

                $inventory = new ProductInventory([
                    'product_id' => $product->id,
                    ...$product->openingInventoryAttributes($mainOpening, $subOpening),
                ]);
                $inventory->tenant_id = $tenantId;
                $inventory->save();

                Model::setEventDispatcher(app('events'));

                try {
                    $purchase = $product->recordOpeningStockPurchase($mainOpening, $subOpening);
                } finally {
                    Model::unsetEventDispatcher();
                }

                if ($purchase !== null) {
                    Purchase::query()->whereKey($purchase->id)->update(['tenant_id' => $tenantId]);

                    PurchaseDetail::query()
                        ->where('purchase_id', $purchase->id)
                        ->whereNull('tenant_id')
                        ->update(['tenant_id' => $tenantId]);

                    SupplierLedger::query()
                        ->where('ledgerable_type', $purchase->getMorphClass())
                        ->where('ledgerable_id', $purchase->id)
                        ->whereNull('tenant_id')
                        ->update(['tenant_id' => $tenantId]);
                }
            });
        }
    }
}
