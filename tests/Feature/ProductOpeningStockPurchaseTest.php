<?php

use App\Enums\SupplierLedgerType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductInventory;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SupplierSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('records opening stock purchase under default supplier with no due', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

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

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 0, subOpening: 24)
    );

    $purchase = $product->recordOpeningStockPurchase(mainOpening: 0, subOpening: 24);

    expect($purchase)->toBeInstanceOf(Purchase::class)
        ->and($purchase->uuid)->not->toBeEmpty()
        ->and($purchase->is_opening)->toBeTrue()
        ->and($purchase->bill_no)->toBe(1)
        ->and((float) $purchase->payable)->toBe(80.0)
        ->and((float) $purchase->paid)->toBe(80.0)
        ->and((float) $purchase->due)->toBe(0.0);

    $detail = PurchaseDetail::query()->where('purchase_id', $purchase->id)->first();

    expect($detail)->not->toBeNull()
        ->and($detail->tenant_id)->toBe($tenant->id)
        ->and($detail->product_id)->toBe($product->id)
        ->and($detail->quantity_in_sub_units)->toBe(24)
        ->and($detail->available_main_sub_qty)->toBe(24)
        ->and($detail->qty_in_text)->toBe('2 Dozon')
        ->and((float) $detail->purchase_rate)->toBe(40.0)
        ->and((float) $detail->net_purchase_rate)->toBe(80.0);

    /** @var ProductInventory $inventory */
    $inventory = $product->inventory;

    expect($inventory->purchased)->toBe(24)
        ->and($inventory->available_stock)->toBe(24);

    $supplier = Supplier::query()->where('is_default', true)->first();
    $ledgers = $supplier->ledgers()->orderBy('id')->get();

    expect($ledgers)->toHaveCount(2)
        ->and($ledgers[0]->type)->toBe(SupplierLedgerType::Purchase)
        ->and((float) $ledgers[0]->credit)->toBe(80.0)
        ->and((float) $ledgers[0]->balance)->toBe(80.0)
        ->and($ledgers[0]->ledgerable_id)->toBe($purchase->id)
        ->and($ledgers[0]->tenant_id)->toBe($tenant->id)
        ->and($ledgers[1]->type)->toBe(SupplierLedgerType::Payment)
        ->and((float) $ledgers[1]->debit)->toBe(80.0)
        ->and((float) $ledgers[1]->balance)->toBe(0.0)
        ->and((float) $supplier->fresh()->wallet_balance)->toBe(0.0);
});

test('skips opening purchase when opening stock is zero', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'kg', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'kg',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'tenant_id' => $tenant->id,
    ]);

    expect($product->recordOpeningStockPurchase(0, 0))->toBeNull()
        ->and(Purchase::query()->count())->toBe(0);
});

test('opening stock purchase uses the latest bill number plus one', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'kg', 'tenant_id' => $tenant->id]);

    Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 4,
        'payable' => 10,
        'paid' => 10,
        'due' => 0,
        'is_opening' => false,
    ]);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'kg',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'tenant_id' => $tenant->id,
    ]);

    expect($product->recordOpeningStockPurchase(10, 0)?->bill_no)->toBe(5);
});

test('opening stock bill number ignores another tenant', function () {
    $tenantA = Tenant::query()->create(['name' => 'Store A']);
    $tenantB = Tenant::query()->create(['name' => 'Store B']);
    $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
    $userB = User::factory()->create(['tenant_id' => $tenantB->id]);

    $this->actingAs($userB);

    $supplierB = Supplier::query()->create([
        'name' => 'Supplier B',
        'is_default' => true,
        'tenant_id' => $tenantB->id,
    ]);

    Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplierB->id,
        'bill_no' => 9,
        'payable' => 10,
        'paid' => 10,
        'due' => 0,
        'is_opening' => false,
    ]);

    $this->actingAs($userA);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'tenant_id' => $tenantA->id,
    ]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenantA->id]);
    $unit = Unit::query()->create(['unit_name' => 'kg', 'tenant_id' => $tenantA->id]);

    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'kg',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'tenant_id' => $tenantA->id,
    ]);

    expect($product->recordOpeningStockPurchase(10, 0)?->bill_no)->toBe(1);
});

test('the product seeder writes default supplier ledger rows for opening stock', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);

    (new BrandSeeder)->__invoke(['tenantId' => $tenant->id]);
    (new CategorySeeder)->__invoke(['tenantId' => $tenant->id]);
    (new UnitSeeder)->__invoke(['tenantId' => $tenant->id]);
    (new SupplierSeeder)->__invoke(['tenantId' => $tenant->id]);
    (new ProductSeeder)->__invoke(['tenantId' => $tenant->id]);

    $supplier = Supplier::query()->where('is_default', true)->first();
    $ledgers = SupplierLedger::query()
        ->where('supplier_id', $supplier->id)
        ->where('type', SupplierLedgerType::Purchase)
        ->get();

    expect($ledgers)->not->toBeEmpty()
        ->and($ledgers->every(fn (SupplierLedger $ledger): bool => $ledger->tenant_id === $tenant->id))->toBeTrue()
        ->and((float) $supplier->fresh()->wallet_balance)->toBe(0.0)
        ->and((float) $supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe(0.0);
});
