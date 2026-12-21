<?php

use App\Filament\Pages\AddPurchase;
use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('a purchased imei is stored unsold for that shop', function () {
    [$product, $purchase, $detail] = imeiPurchaseFixture($this);

    $imei = ProductImei::query()->create([
        'product_id' => $product->id,
        'imei' => '123456789012345',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
    ]);

    expect($imei->is_sold)->toBeFalse()
        ->and($imei->order_id)->toBeNull()
        ->and($imei->order_detail_id)->toBeNull()
        ->and($imei->product->is($product))->toBeTrue()
        ->and(ProductImei::query()->unsold()->count())->toBe(1);
});

test('the same imei cannot be stored twice in one shop', function () {
    [$product, $purchase, $detail] = imeiPurchaseFixture($this);

    ProductImei::query()->create([
        'product_id' => $product->id,
        'imei' => '123456789012345',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
    ]);

    expect(fn () => ProductImei::query()->create([
        'product_id' => $product->id,
        'imei' => '123456789012345',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
    ]))->toThrow(QueryException::class);
});

test('saving an imei purchase stores one unsold row per tag', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);

    $purchase = Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 2,
            'qty_in_text' => '2 Pices',
            'purchase_rate' => 12000,
            'net_purchase_rate' => 24000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 24000]],
        walletPaid: 0,
        note: null,
    );

    $detail = $purchase->details()->first();
    $imeis = ProductImei::query()->orderBy('imei')->get();

    expect($imeis)->toHaveCount(2)
        ->and($imeis[0]->imei)->toBe('111111111111111')
        ->and($imeis[1]->imei)->toBe('222222222222222')
        ->and($imeis[0]->is_sold)->toBeFalse()
        ->and($imeis[0]->purchase_id)->toBe($purchase->id)
        ->and($imeis[0]->purchase_detail_id)->toBe($detail?->id)
        ->and($imeis[0]->product_id)->toBe($product->id)
        ->and($imeis[0]->tenant_id)->toBe($product->tenant_id)
        ->and($imeis[0]->order_id)->toBeNull();
});

test('saving five hundred imeis stores every tag', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);
    $imeis = [];

    for ($number = 1; $number <= 500; $number++) {
        $imeis[] = str_pad((string) $number, 15, '0', STR_PAD_LEFT);
    }

    Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 500,
            'qty_in_text' => '500 Pices',
            'purchase_rate' => 10,
            'net_purchase_rate' => 5000,
            'imeis' => $imeis,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 5000]],
        walletPaid: 0,
        note: null,
    );

    expect(ProductImei::query()->count())->toBe(500)
        ->and(ProductImei::query()->where('imei', '000000000000001')->exists())->toBeTrue()
        ->and(ProductImei::query()->where('imei', '000000000000500')->exists())->toBeTrue();
});

test('a line with more than five hundred imeis is refused', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);
    $imeis = [];

    for ($number = 1; $number <= 501; $number++) {
        $imeis[] = str_pad((string) $number, 15, '0', STR_PAD_LEFT);
    }

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 501,
            'qty_in_text' => '501 Pices',
            'purchase_rate' => 10,
            'net_purchase_rate' => 5010,
            'imeis' => $imeis,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 5010]],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'A line can include at most 500 IMEIs');

    expect(Purchase::query()->count())->toBe(0)
        ->and(ProductImei::query()->count())->toBe(0);
});

test('add purchase save stores the line imei tags', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);

    $page = new AddPurchase;
    $page->supplier_id = $supplier->id;
    $page->purchase_date = '2026-12-20';
    $page->lines = [[
        'product_id' => $product->id,
        'product_name' => 'Samsung A05',
        'rate' => '12000.00',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 1,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'sub_total' => '12000.00',
        'has_imei' => true,
        'imeis' => ['123456789012345'],
    ]];
    $page->payment_rows = [
        ['account_id' => $account->id, 'amount' => '12000'],
    ];
    $page->submitPurchase();

    expect(ProductImei::query()->count())->toBe(1)
        ->and(ProductImei::query()->value('imei'))->toBe('123456789012345')
        ->and(Purchase::query()->count())->toBe(1);
});

test('a second purchase with an existing shop imei is refused', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);

    Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 12000,
            'net_purchase_rate' => 12000,
            'imeis' => ['123456789012345'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 12000]],
        walletPaid: 0,
        note: null,
    );

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 12000,
            'net_purchase_rate' => 12000,
            'imeis' => ['123456789012345'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 12000]],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'This IMEI already exists');

    expect(Purchase::query()->count())->toBe(1)
        ->and(ProductImei::query()->count())->toBe(1);
});

test('the same imei twice on one bill is refused', function () {
    [$product, $supplier, $account] = imeiRecordFixture($this);
    $second = Product::query()->create([
        'product_name' => 'Nokia 105',
        'category_id' => $product->category_id,
        'unit_id' => $product->unit_id,
        'main_unit_name' => 'Pices',
        'sale_price' => 2000,
        'purchase_cost' => 1500,
        'has_imei' => true,
    ]);
    $second->inventory()->create($second->openingInventoryAttributes(0, 0));

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [
            [
                'product_id' => $product->id,
                'quantity_in_sub_units' => 1,
                'qty_in_text' => '1 Pices',
                'purchase_rate' => 12000,
                'net_purchase_rate' => 12000,
                'imeis' => ['123456789012345'],
            ],
            [
                'product_id' => $second->id,
                'quantity_in_sub_units' => 1,
                'qty_in_text' => '1 Pices',
                'purchase_rate' => 1500,
                'net_purchase_rate' => 1500,
                'imeis' => ['123456789012345'],
            ],
        ],
        payments: [['account_id' => $account->id, 'amount' => 13500]],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'This IMEI is already added');

    expect(Purchase::query()->count())->toBe(0)
        ->and(ProductImei::query()->count())->toBe(0);
});

test('a normal product purchase writes no imei rows', function () {
    [$imeiProduct, $supplier, $account] = imeiRecordFixture($this);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $imeiProduct->category_id,
        'unit_id' => $imeiProduct->unit_id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $rice->inventory()->create($rice->openingInventoryAttributes(0, 0));

    Purchase::record(
        supplier: $supplier,
        date: '2026-12-20',
        lines: [[
            'product_id' => $rice->id,
            'quantity_in_sub_units' => 3,
            'qty_in_text' => '3 Pices',
            'purchase_rate' => 10,
            'net_purchase_rate' => 30,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 30]],
        walletPaid: 0,
        note: null,
    );

    expect(Purchase::query()->count())->toBe(1)
        ->and(ProductImei::query()->count())->toBe(0);
});

/**
 * @return array{0: Product, 1: Purchase, 2: PurchaseDetail}
 */
function imeiPurchaseFixture(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $supplier = Supplier::query()->create([
        'name' => 'Phone Supplier',
        'wallet_balance' => 0,
    ]);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 12000,
        'has_imei' => true,
    ]);
    $purchase = Purchase::query()->create([
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'date' => now()->toDateString(),
        'payable' => 12000,
        'paid' => 12000,
        'due' => 0,
        'is_opening' => false,
    ]);
    $detail = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 12000,
        'net_purchase_rate' => 12000,
    ]);

    return [$product, $purchase, $detail];
}

/**
 * @return array{0: Product, 1: Supplier, 2: Account}
 */
function imeiRecordFixture(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $supplier = Supplier::query()->create([
        'name' => 'Phone Supplier',
        'wallet_balance' => 0,
    ]);
    $supplier->recordOpeningLedger();
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100000]);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 12000,
        'has_imei' => true,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    return [$product, $supplier, $account];
}
