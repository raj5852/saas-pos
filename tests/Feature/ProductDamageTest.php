<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Damage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;

uses(RefreshDatabase::class);

function attachPurchaseBatch(Product $product, int $quantityInSubUnits, string $date, int $billNo): PurchaseDetail
{
    $supplier = Supplier::query()->firstOrCreate(
        [
            'tenant_id' => $product->tenant_id,
            'is_default' => true,
        ],
        [
            'name' => 'Default Supplier',
        ],
    );

    $purchase = Purchase::query()->create([
        'date' => $date,
        'supplier_id' => $supplier->id,
        'bill_no' => $billNo,
        'payable' => 0,
        'paid' => 0,
        'due' => 0,
        'is_opening' => false,
        'tenant_id' => $product->tenant_id,
    ]);

    return PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => $quantityInSubUnits,
        'qty_in_text' => 'batch',
        'purchase_rate' => 40,
        'net_purchase_rate' => 0,
        'tenant_id' => $product->tenant_id,
    ]);
}

/**
 * @param  list<int>  $purchaseBatches
 * @return array{0: Product, 1: array<string, mixed>}
 */
function createProductWithDualUnitInventory(int $availableStock, array $purchaseBatches = []): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    test()->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $dozen = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
        'tenant_id' => $tenant->id,
    ]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Test product',
        'category_id' => $category->id,
        'unit_id' => $dozen->id,
        'sub_unit' => $pieces->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'unit_operator' => '*',
        'related_by_value' => 12,
        'sale_price' => 50,
        'sub_unit_sale_price' => 4.17,
        'purchase_cost' => 40,
        'tenant_id' => $tenant->id,
    ]);

    $inventory = $product->openingInventoryAttributes(
        intdiv($availableStock, 12),
        $availableStock % 12,
    );

    $product->inventory()->create($inventory);

    foreach ($purchaseBatches as $index => $batchQty) {
        attachPurchaseBatch(
            $product,
            $batchQty,
            sprintf('2026-11-%02d', $index + 1),
            $index + 1,
        );
    }

    return [$product->fresh(['inventory']), ['tenant' => $tenant, 'user' => $user]];
}

test('record damage reduces available stock and increases damaged for dual unit product', function () {
    [$product] = createProductWithDualUnitInventory(38, [38]);

    $recorder = app(ProductDamageRecorder::class);

    $damage = $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 2,
        'main_sub_qty' => 14,
        'main_sub_qty_in_text' => '1 Dozon 2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Broken',
    ]);

    $product->inventory?->refresh();

    expect($damage)->toBeInstanceOf(Damage::class)
        ->and($damage->purchase_detail_allocations)->toHaveCount(1)
        ->and($product->inventory?->available_stock)->toBe(24)
        ->and($product->inventory?->available_stock_in_text)->toBe('2 Dozon')
        ->and($product->inventory?->damaged)->toBe(14)
        ->and($product->inventory?->damaged_in_text)->toBe('1 Dozon 2 Pices')
        ->and((float) $product->inventory?->purchase_value)->toBe(80.0);

    $detail = PurchaseDetail::query()->first();

    expect($detail?->available_main_sub_qty)->toBe(24)
        ->and($detail?->damage_main_sub_qty)->toBe(14);
});

test('damage quantity from units for single unit product uses main qty only', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Single unit',
        'category_id' => $category->id,
        'unit_id' => $pieces->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 20, subOpening: 0),
    );

    attachPurchaseBatch($product, 20, '2026-11-01', 1);

    $recorder = app(ProductDamageRecorder::class);

    expect($recorder->quantityFromUnits($product, 5, 99))->toBe(5)
        ->and($recorder->quantityInText($product, 5, 0))->toBe('5 Pices');

    $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 5,
        'sub_unit_qty' => null,
        'main_sub_qty' => 5,
        'main_sub_qty_in_text' => '5 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(15)
        ->and($product->inventory?->damaged)->toBe(5);
});

test('deleting damage restores available stock and reduces damaged totals', function () {
    [$product] = createProductWithDualUnitInventory(38, [38]);

    $recorder = app(ProductDamageRecorder::class);

    $damage = $recorder->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 2,
        'main_sub_qty' => 14,
        'main_sub_qty_in_text' => '1 Dozon 2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Broken',
    ]);

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(24)
        ->and($product->inventory?->damaged)->toBe(14);

    expect($recorder->deleteRecord($damage))->toBeTrue()
        ->and(Damage::query()->find($damage->id))->toBeNull();

    $product->inventory?->refresh();

    expect($product->inventory?->available_stock)->toBe(38)
        ->and($product->inventory?->available_stock_in_text)->toBe('3 Dozon 2 Pices')
        ->and($product->inventory?->damaged)->toBe(0)
        ->and($product->inventory?->damaged_in_text)->toBe('0 Dozon');

    $detail = PurchaseDetail::query()->first();

    expect($detail?->available_main_sub_qty)->toBe(38)
        ->and($detail?->damage_main_sub_qty)->toBe(0);
});

test('record damage throws when quantity exceeds available stock', function () {
    [$product] = createProductWithDualUnitInventory(10, [10]);

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 1,
        'main_sub_qty' => 13,
        'main_sub_qty_in_text' => '1 Dozon 1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);
})->throws(RuntimeException::class, 'Damage quantity exceeds available stock.');

test('damage allocates fifo across purchase detail lines', function () {
    $perBatch = (5 * 12) + 1;

    [$product] = createProductWithDualUnitInventory($perBatch * 3, [$perBatch, $perBatch, $perBatch]);

    $details = PurchaseDetail::query()->orderBy('id')->get();

    $damage = app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 10,
        'sub_unit_qty' => 0,
        'main_sub_qty' => 120,
        'main_sub_qty_in_text' => '10 Dozon',
        'date' => now()->toDateString(),
        'note' => 'Bulk spoilage',
    ]);

    $details->each->refresh();

    expect($damage->purchase_detail_allocations)->toHaveCount(2)
        ->and($details[0]->available_main_sub_qty)->toBe(0)
        ->and($details[0]->damage_main_sub_qty)->toBe($perBatch)
        ->and($details[1]->available_main_sub_qty)->toBe($perBatch - 59)
        ->and($details[1]->damage_main_sub_qty)->toBe(59)
        ->and($details[2]->available_main_sub_qty)->toBe($perBatch)
        ->and((int) ($details[2]->damage_main_sub_qty ?? 0))->toBe(0);
});

test('damaging two unsold imeis lowers stock and marks those rows damaged', function () {
    [$product, $account] = damageImeiFixture($this);

    $damage = app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 2,
        'sub_unit_qty' => null,
        'main_sub_qty' => 2,
        'main_sub_qty_in_text' => '2 Pices',
        'date' => now()->toDateString(),
        'note' => 'Cracked',
        'imeis' => ['111111111111111', '222222222222222'],
    ]);

    $first = ProductImei::query()->where('imei', '111111111111111')->first();
    $second = ProductImei::query()->where('imei', '222222222222222')->first();

    expect($damage->imeis)->toBe(['111111111111111', '222222222222222'])
        ->and($first?->damage_id)->toBe($damage->id)
        ->and($second?->damage_id)->toBe($damage->id)
        ->and($product->inventory()->first()?->available_stock)->toBe(0)
        ->and($product->inventory()->first()?->damaged)->toBe(2)
        ->and(ProductImei::query()->unsold()->where('product_id', $product->id)->count())->toBe(0);

    $customer = Customer::query()->create(['name' => 'Karim Mia', 'wallet_balance' => 0]);

    expect(fn () => Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 15000,
            'net_amount' => 15000,
            'imeis' => ['111111111111111'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 15000]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'This IMEI is not in stock');
});

test('a sold unknown or other product imei is refused and writes no damage', function (string $imei) {
    [$product] = damageImeiFixture($this);
    $customer = Customer::query()->create(['name' => 'Karim Mia', 'wallet_balance' => 0]);
    $account = Account::query()->where('name', 'Cash')->firstOrFail();

    if ($imei === 'sold') {
        Order::record(
            customer: $customer,
            date: now()->toDateString(),
            lines: [[
                'product_id' => $product->id,
                'main_sub_qty' => 1,
                'qty_in_text' => '1 Pices',
                'price' => 15000,
                'net_amount' => 15000,
                'imeis' => ['111111111111111'],
            ]],
            payments: [['account_id' => $account->id, 'amount' => 15000]],
            walletPaid: 0,
            discount: null,
            isFlatDiscount: null,
            discountAmount: 0,
            note: null,
        );
        $imei = '111111111111111';
    }

    expect(fn () => app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => null,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
        'imeis' => [$imei],
    ]))->toThrow(RuntimeException::class, 'This IMEI is not in stock');

    expect(Damage::query()->count())->toBe(0)
        ->and(ProductImei::query()->whereNotNull('damage_id')->count())->toBe(0);
})->with([
    'sold' => ['sold'],
    'unknown' => ['999999999999999'],
    'other product' => ['333333333333333'],
]);

test('deleting an imei damage restores stock and clears damage_id', function () {
    [$product] = damageImeiFixture($this);

    $damage = app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 2,
        'sub_unit_qty' => null,
        'main_sub_qty' => 2,
        'main_sub_qty_in_text' => '2 Pices',
        'date' => now()->toDateString(),
        'note' => null,
        'imeis' => ['111111111111111', '222222222222222'],
    ]);

    expect(app(ProductDamageRecorder::class)->deleteRecord($damage))->toBeTrue();

    expect(ProductImei::query()->where('imei', '111111111111111')->value('damage_id'))->toBeNull()
        ->and(ProductImei::query()->where('imei', '222222222222222')->value('damage_id'))->toBeNull()
        ->and($product->inventory()->first()?->available_stock)->toBe(2)
        ->and(ProductImei::query()->unsold()->where('product_id', $product->id)->count())->toBe(2);
});

test('a normal product damage writes no imei change', function () {
    [$product] = createProductWithDualUnitInventory(38, [38]);

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => 2,
        'main_sub_qty' => 14,
        'main_sub_qty_in_text' => '1 Dozon 2 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);

    expect(ProductImei::query()->count())->toBe(0)
        ->and(Damage::query()->first()?->imeis)->toBeNull();
});

/**
 * @return array{0: Product, 1: Account}
 */
function damageImeiFixture(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Phone Supplier', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));
    $other = Product::query()->create([
        'product_name' => 'Nokia 105',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 2000,
        'purchase_cost' => 1500,
        'has_imei' => true,
    ]);
    $other->inventory()->create($other->openingInventoryAttributes(0, 0));

    Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 2,
            'qty_in_text' => '2 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 20000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 20000]],
        walletPaid: 0,
        note: null,
    );
    Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $other->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 1500,
            'net_purchase_rate' => 1500,
            'imeis' => ['333333333333333'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 1500]],
        walletPaid: 0,
        note: null,
    );

    return [$product, $account];
}
