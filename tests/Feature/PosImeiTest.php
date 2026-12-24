<?php

use App\Filament\Pages\Pos;
use App\Filament\Pages\SaleEdit;
use App\Filament\Pages\SaleReturn;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BulkSmsBdGateway;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('pos adds an imei product with qty zero and the tag box', function () {
    [$page, $product] = posImeiPage();

    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['has_imei'])->toBeTrue()
        ->and($page->lines[0]['imeis'])->toBe([])
        ->and($page->lines[0]['qty_main'])->toBe(0)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(0)
        ->and($page->imeiFocusIndex)->toBe(0);

    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['qty_main'])->toBe(0)
        ->and($page->imeiFocusIndex)->toBe(0);

    config(['app.env' => 'local']);

    $this->get(Pos::getUrl())
        ->assertOk()
        ->assertSee('Enter, comma, or paste to add');
});

test('scanning an unsold imei adds that product and tag', function () {
    [$page, $product] = posImeiPage();

    $page->appendProductLineByCode('111111111111111');

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_id'])->toBe($product->id)
        ->and($page->lines[0]['imeis'])->toBe(['111111111111111'])
        ->and($page->lines[0]['qty_main'])->toBe(1)
        ->and($page->barcodeInput)->toBe('');
});

test('scanning an unsold serial adds that product and tag', function () {
    [$page, $product] = posImeiPage();

    $page->appendProductLineBySerial('111111111111111');

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_id'])->toBe($product->id)
        ->and($page->lines[0]['imeis'])->toBe(['111111111111111'])
        ->and($page->lines[0]['qty_main'])->toBe(1)
        ->and($page->serialInput)->toBe('');
});

test('scanning a second serial of the same product raises the line quantity', function () {
    [$page, $product] = posImeiPage();

    $page->appendProductLineBySerial('111111111111111');
    $page->appendProductLineBySerial('222222222222222');

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_id'])->toBe($product->id)
        ->and($page->lines[0]['imeis'])->toBe(['111111111111111', '222222222222222'])
        ->and($page->lines[0]['qty_main'])->toBe(2)
        ->and($page->serialInput)->toBe('');
});

test('an unknown serial adds no pos line', function () {
    [$page] = posImeiPage();

    $page->appendProductLineBySerial('999999999999999');

    expect($page->lines)->toBe([]);
});

test('a sold serial adds no pos line', function () {
    [$page, $product, $customer, $account] = posImeiPage();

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

    $page->appendProductLineBySerial('111111111111111');

    expect($page->lines)->toBe([]);
});

test('a damaged serial adds no pos line', function () {
    [$page, $product] = posImeiPage();

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => null,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
        'imeis' => ['111111111111111'],
    ]);

    $page->appendProductLineBySerial('111111111111111');

    expect($page->lines)->toBe([]);
});

test('pos shows search serial only when imei is enabled', function () {
    posImeiPage();

    $this->get(Pos::getUrl())
        ->assertOk()
        ->assertDontSee('Search Serial');

    Setting::current()->update(['has_imei' => true]);

    $this->get(Pos::getUrl())
        ->assertOk()
        ->assertSee('Search Serial')
        ->assertSee("\$entangle('serialInput', false)", false)
        ->assertDontSee("\$entangle('serialInput', true)", false);
});

test('saving a pos sale with two unsold imeis marks those rows sold and sells stock fifo', function () {
    [$page, $product, $customer, $account] = posImeiPage();

    $page->appendProductLine($product->id);
    $page->lines[0]['imeis'] = ['111111111111111', '222222222222222'];
    $page->syncLineTotals();
    $page->attemptPayment();
    $page->payment_rows = [
        ['account_id' => (string) $account->id, 'amount' => '30000'],
    ];

    $page->submitOrder(app(BulkSmsBdGateway::class));

    $order = Order::query()->first();
    $imeis = ProductImei::query()->where('product_id', $product->id)->orderBy('imei')->get();

    expect($order)->not->toBeNull()
        ->and((float) $order->receivable)->toBe(30000.0)
        ->and((float) $order->purchase_cost)->toBe(22000.0)
        ->and($order->details()->first()?->main_sub_qty)->toBe(2)
        ->and($imeis)->toHaveCount(2)
        ->and($imeis[0]->is_sold)->toBeTrue()
        ->and($imeis[1]->is_sold)->toBeTrue()
        ->and($imeis[0]->order_id)->toBe($order->id)
        ->and($imeis[1]->order_id)->toBe($order->id)
        ->and($product->inventory()->first()?->available_stock)->toBe(0)
        ->and($product->inventory()->first()?->sold)->toBe(2)
        ->and($customer->fresh()->wallet_balance)->toBe('0.00');
});

test('an unknown sold other product or duplicate imei is refused and writes no sale', function (array $imeis, string $message) {
    [$page, $product, $customer, $account, $other] = posImeiPage();

    if ($imeis === ['sold']) {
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
        $imeis = ['111111111111111'];
    }

    if ($imeis === ['other']) {
        $imeis = ['333333333333333'];
    }

    $before = Order::query()->count();

    expect(fn () => Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => count($imeis),
            'qty_in_text' => count($imeis).' Pices',
            'price' => 15000,
            'net_amount' => 15000 * count($imeis),
            'imeis' => $imeis,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 15000 * count($imeis)]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, $message);

    expect(Order::query()->count())->toBe($before)
        ->and(ProductImei::query()->where('imei', '222222222222222')->value('is_sold'))->toBeFalse()
        ->and($other->id)->toBeGreaterThan(0);
})->with([
    'unknown' => [['999999999999999'], 'This IMEI is not in stock'],
    'sold' => [['sold'], 'This IMEI is already sold'],
    'other product' => [['other'], 'This IMEI is not in stock'],
    'duplicate' => [['111111111111111', '111111111111111'], 'This IMEI is already added'],
]);

test('a damaged imei cannot be sold from pos', function () {
    [$page, $product, $customer, $account] = posImeiPage();

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => null,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
        'imeis' => ['111111111111111'],
    ]);

    $page->appendProductLineByCode('111111111111111');

    expect($page->lines)->toBe([]);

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

test('a normal product sale writes no imei change', function () {
    [$page, $product, $customer, $account] = posImeiPage();
    $normal = Product::query()->create([
        'product_name' => 'Case',
        'category_id' => $product->category_id,
        'unit_id' => $product->unit_id,
        'main_unit_name' => 'Pices',
        'sale_price' => 200,
        'purchase_cost' => 80,
    ]);
    $normal->inventory()->create($normal->openingInventoryAttributes(mainOpening: 3, subOpening: 0));

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $normal->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 200,
            'net_amount' => 200,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 200]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    expect($order->details()->first()?->main_sub_qty)->toBe(1)
        ->and(ProductImei::query()->where('is_sold', true)->count())->toBe(0)
        ->and(ProductImei::query()->count())->toBe(3);
});

test('voiding an imei sale makes those imeis unsold again', function () {
    [, $product, $customer, $account] = posImeiPage();

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 2,
            'qty_in_text' => '2 Pices',
            'price' => 15000,
            'net_amount' => 30000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 30000]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    $order->void();

    $imeis = ProductImei::query()->where('product_id', $product->id)->orderBy('imei')->get();

    expect($imeis[0]->is_sold)->toBeFalse()
        ->and($imeis[1]->is_sold)->toBeFalse()
        ->and($imeis[0]->order_id)->toBeNull()
        ->and($imeis[1]->order_detail_id)->toBeNull()
        ->and($product->inventory()->first()?->available_stock)->toBe(2);
});

test('returning one sold imei makes only that row unsold', function () {
    [, $product, $customer, $account] = posImeiPage();

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 2,
            'qty_in_text' => '2 Pices',
            'price' => 15000,
            'net_amount' => 30000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 30000]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );
    $detail = $order->details()->firstOrFail();
    $page = new SaleReturn;
    $page->mount($order);

    expect($page->returnLines()[0]['hasImei'])->toBeTrue()
        ->and($page->returnLines()[0]['soldImeis'])->toBe(['111111111111111', '222222222222222']);

    $order->recordReturn([
        [
            'order_detail_id' => $detail->id,
            'main_sub_qty' => 1,
            'imeis' => ['111111111111111'],
        ],
    ], true, 15000, $account->id);

    $first = ProductImei::query()->where('imei', '111111111111111')->first();
    $second = ProductImei::query()->where('imei', '222222222222222')->first();

    expect($first?->is_sold)->toBeFalse()
        ->and($first?->order_id)->toBeNull()
        ->and($second?->is_sold)->toBeTrue()
        ->and($second?->order_id)->toBe($order->id)
        ->and($product->inventory()->first()?->available_stock)->toBe(1)
        ->and($order->fresh()->product_returned)->toBe('15000.00');
});

test('voiding an imei return marks that imei sold again', function () {
    [, $product, $customer, $account] = posImeiPage();

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 2,
            'qty_in_text' => '2 Pices',
            'price' => 15000,
            'net_amount' => 30000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 30000]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );
    $detail = $order->details()->firstOrFail();
    $returnList = $order->recordReturn([
        [
            'order_detail_id' => $detail->id,
            'main_sub_qty' => 1,
            'imeis' => ['111111111111111'],
        ],
    ], true, 15000, $account->id);

    $returnList->void();

    $first = ProductImei::query()->where('imei', '111111111111111')->first();

    expect($first?->is_sold)->toBeTrue()
        ->and($first?->order_id)->toBe($order->id)
        ->and($first?->order_detail_id)->toBe($detail->id)
        ->and($product->inventory()->first()?->available_stock)->toBe(0);
});

test('sale edit can remove one imei and sell a replacement', function () {
    [, $product, $customer, $account] = posImeiPage();

    $order = Order::record(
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
    $detail = $order->details()->firstOrFail();

    $page = new SaleEdit;
    $page->mount($order);
    $lines = $page->editLines();

    expect($lines[0]['tracksImeis'])->toBeTrue()
        ->and($lines[0]['imeis'])->toBe(['111111111111111']);

    $order->revise([[
        'order_detail_id' => $detail->id,
        'product_id' => $product->id,
        'qty_main' => 1,
        'qty_sub' => 0,
        'price' => 15000,
        'imeis' => ['222222222222222'],
    ]]);

    $first = ProductImei::query()->where('imei', '111111111111111')->first();
    $second = ProductImei::query()->where('imei', '222222222222222')->first();

    expect($first?->is_sold)->toBeFalse()
        ->and($first?->order_id)->toBeNull()
        ->and($second?->is_sold)->toBeTrue()
        ->and($second?->order_id)->toBe($order->id)
        ->and($product->inventory()->first()?->available_stock)->toBe(1)
        ->and($product->inventory()->first()?->sold)->toBe(1);
});

/**
 * @return array{0: Pos, 1: Product, 2: Customer, 3: Account, 4: Product}
 */
function posImeiPage(): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    test()->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 0,
        'is_default' => false,
    ]);
    $customer->recordOpeningLedger();

    $supplier = Supplier::query()->create([
        'name' => 'Phone Supplier',
        'wallet_balance' => 0,
    ]);
    $supplier->recordOpeningLedger();
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'product_code' => '0000000099',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 12000,
        'has_imei' => true,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));
    $other = Product::query()->create([
        'product_name' => 'Nokia 105',
        'product_code' => '0000000088',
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
        date: '2026-11-01',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 10000,
            'imeis' => ['111111111111111'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 10000]],
        walletPaid: 0,
        note: null,
    );
    Purchase::record(
        supplier: $supplier,
        date: '2026-11-20',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 12000,
            'net_purchase_rate' => 12000,
            'imeis' => ['222222222222222'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 12000]],
        walletPaid: 0,
        note: null,
    );
    Purchase::record(
        supplier: $supplier,
        date: '2026-11-21',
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

    $page = new Pos;
    $page->mount();
    $page->customer_id = $customer->id;
    $page->selectedCustomerName = $customer->name;

    return [$page, $product, $customer, $account, $other];
}
