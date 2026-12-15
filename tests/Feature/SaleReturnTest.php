<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\SaleReturn;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\ReturnListProduct;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('the return page shows the sale and its lines', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'related_by_value' => 12,
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $order = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount_amount' => 20,
        'receivable' => 180,
        'paid' => 150,
        'due' => 30,
        'purchase_cost' => 100,
        'profit' => 80,
        'is_paid' => false,
    ]);
    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'main_sub_qty' => 2,
        'qty_in_text' => '2 Pices',
        'price' => 100,
        'net_amount' => 200,
    ]);

    config(['app.env' => 'local']);

    $this->get(SaleReturn::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('Return')
        ->assertSee('Karim Mia')
        ->assertSee('Rice')
        ->assertSee('Dozon')
        ->assertSee('Pices')
        ->assertSee('No return')
        ->assertSee('Do you want to return money also?')
        ->assertSee('12');
});

test('a return page from another shop is not found', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $order = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'receivable' => 180,
        'paid' => 0,
        'due' => 180,
        'purchase_cost' => 100,
        'profit' => 80,
        'is_paid' => false,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    config(['app.env' => 'local']);

    $this->get(SaleReturn::getUrl(['order' => $order]))
        ->assertNotFound();
});

test('a guest is sent to the panel login from a return page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $order = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 4,
        'receivable' => 50,
        'paid' => 50,
        'due' => 0,
        'purchase_cost' => 30,
        'profit' => 20,
        'is_paid' => true,
    ]);

    auth()->logout();

    $this->get(SaleReturn::getUrl(['order' => $order]))
        ->assertRedirect(route('filament.user.auth.login'));
});

test('a sub unit return prices a full main unit from the main unit price', function () {
    [$order, $account] = subUnitSale($this);
    $page = new SaleReturn;
    $page->mount($order);
    $lines = $page->returnLines();
    $dozen = collect($lines)->firstWhere('qtyText', '1 Dozon');
    $pieces = collect($lines)->firstWhere('qtyText', '2 Pices');

    expect($dozen['hasSubUnit'])->toBeTrue()
        ->and($dozen['factor'])->toBe(12)
        ->and($dozen['unitPrice'])->toBe(650.0)
        ->and($dozen['qtyMain'])->toBe(1)
        ->and($dozen['qtySub'])->toBe(0)
        ->and($pieces['qtyMain'])->toBe(0)
        ->and($pieces['qtySub'])->toBe(2);

    $order->recordReturn([
        ['order_detail_id' => $dozen['id'], 'main_sub_qty' => 12],
        ['order_detail_id' => $pieces['id'], 'main_sub_qty' => 2],
    ], true, 758.33, $account->id);

    $amounts = ReturnListProduct::query()->pluck('amount', 'order_detail_id');

    expect((float) $amounts[$dozen['id']])->toBe(650.0)
        ->and((float) $amounts[$pieces['id']])->toBe(108.33);
});

test('an unpaid cash return keeps the paid amount as customer advance and restores the batch', function () {
    [$order, $customer, $account, $product] = paidSale($this, cash: 800, withBatch: true);
    $detail = $order->details()->firstOrFail();

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 8],
    ], false, 0, null);

    $order->refresh();
    $customer->refresh();
    $account->refresh();
    $batch = PurchaseDetail::query()->first();
    $inventory = $product->inventory()->first();

    expect((float) $order->product_returned)->toBe(800.0)
        ->and((float) $order->paid)->toBe(800.0)
        ->and((float) $order->due)->toBe(0.0)
        ->and($order->is_paid)->toBeTrue()
        ->and((float) $order->purchase_cost)->toBe(0.0)
        ->and((float) $order->profit)->toBe(0.0)
        ->and($customer->wallet_balance)->toBe('-800.00')
        ->and((float) $customer->ledgers()->where('type', CustomerLedgerType::Return)->value('debit'))->toBe(800.0)
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Payment)->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and((float) $account->current_balance)->toBe(1800.0)
        ->and((int) $inventory->available_stock)->toBe(10)
        ->and((int) $inventory->sold)->toBe(0)
        ->and((int) $inventory->returned)->toBe(8)
        ->and((int) $batch->available_main_sub_qty)->toBe(10)
        ->and((int) $batch->sold_main_sub_qty)->toBe(0);
});

test('returning the full paid amount in cash leaves the wallet unchanged', function () {
    [$order, $customer, $account] = paidSale($this, cash: 800);
    $detail = $order->details()->firstOrFail();

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 8],
    ], true, 800, $account->id);

    $order->refresh();
    $customer->refresh();
    $account->refresh();

    expect($customer->wallet_balance)->toBe('0.00')
        ->and((float) $account->current_balance)->toBe(1000.0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(1)
        ->and((float) $customer->ledgers()->where('type', CustomerLedgerType::Payment)->value('credit'))->toBe(800.0)
        ->and((float) $order->product_returned)->toBe(800.0);
});

test('a partial cash refund keeps the rest as customer advance', function () {
    [$order, $customer, $account] = paidSale($this, cash: 800);
    $detail = $order->details()->firstOrFail();

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 8],
    ], true, 700, $account->id);

    $customer->refresh();
    $account->refresh();

    expect($customer->wallet_balance)->toBe('-100.00')
        ->and((float) $account->current_balance)->toBe(1100.0)
        ->and((float) $customer->ledgers()->where('type', CustomerLedgerType::Payment)->value('credit'))->toBe(700.0);
});

test('a return within the due only reduces the due', function () {
    [$order, $customer, $account] = paidSale($this, cash: 500);
    $detail = $order->details()->firstOrFail();

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 2],
    ], false, 0, null);

    $order->refresh();
    $customer->refresh();
    $account->refresh();

    expect((float) $order->due)->toBe(100.0)
        ->and((float) $order->paid)->toBe(500.0)
        ->and((float) $order->product_returned)->toBe(200.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($customer->wallet_balance)->toBe('0.00')
        ->and((float) $account->current_balance)->toBe(1500.0);
});

test('a walk-in return without the full cash refund is rejected', function () {
    [$order, $customer] = paidSale($this, cash: 800, walkIn: true);
    $detail = $order->details()->firstOrFail();

    expect(fn () => $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 8],
    ], false, 0, null))->toThrow(InvalidArgumentException::class, 'Walk-in return must be paid back in cash.');

    expect($customer->fresh()->wallet_balance)->toBe('0.00')
        ->and((float) $order->fresh()->product_returned)->toBe(0.0);
});

test('a discounted sale refunds only the money the customer paid', function () {
    [$order, $customer] = discountedSale($this);
    $detail = $order->details()->firstOrFail();

    expect((float) $order->receivable)->toBe(80.0)
        ->and((float) $order->paid)->toBe(50.0)
        ->and((float) $order->due)->toBe(30.0);

    expect(fn () => $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], true, 70, null))->toThrow(InvalidArgumentException::class, 'Cash refund cannot exceed the paid amount.');

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], false, 0, null);

    $order->refresh();
    $customer->refresh();

    expect((float) $order->product_returned)->toBe(80.0)
        ->and((float) $order->due)->toBe(0.0)
        ->and((float) $order->paid)->toBe(50.0)
        ->and($customer->wallet_balance)->toBe('-50.00');
});

test('a return above the remaining sold quantity is rejected', function () {
    [$order, $customer, $account, $product] = paidSale($this, cash: 800);
    $detail = $order->details()->firstOrFail();

    expect(fn () => $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 9],
    ], false, 0, null))->toThrow(InvalidArgumentException::class, 'Return quantity exceeds the sold quantity.');

    expect((int) $product->inventory()->first()->available_stock)->toBe(2)
        ->and($customer->fresh()->wallet_balance)->toBe('0.00');
});

test('a later return can return another piece of the same sale', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(10, 0));

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 5,
            'qty_in_text' => '5 Pices',
            'price' => 100,
            'net_amount' => 500,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 500]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );
    $detail = $order->details()->firstOrFail();

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], false, 0, null);

    config(['app.env' => 'local']);

    $page = new SaleReturn;
    $page->mount($order->fresh());
    $line = $page->returnLines()[0];

    expect($line['qtyText'])->toBe('4 Pices')
        ->and($line['ordered'])->toBe(4)
        ->and($line['qtyMain'])->toBe(4);

    $this->get(SaleReturn::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('4 Pices');

    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], false, 0, null);

    $available = (int) $product->inventory()->value('available_stock');
    $sold = (int) $product->inventory()->value('sold');

    expect(ReturnListProduct::query()->orderBy('id')->pluck('main_sub_unit')->all())->toBe([1, 1])
        ->and($available)->toBe(7)
        ->and($sold)->toBe(3);

    expect(fn () => $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 4],
    ], false, 0, null))->toThrow(InvalidArgumentException::class, 'Return quantity exceeds the sold quantity.');

    expect((int) $product->inventory()->value('available_stock'))->toBe($available)
        ->and((int) $product->inventory()->value('sold'))->toBe($sold)
        ->and(ReturnListProduct::query()->count())->toBe(2);
});

/**
 * @return array{0: Order, 1: Customer}
 */
function discountedSale(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(5, 0));

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 100,
            'net_amount' => 100,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 50]],
        walletPaid: 0,
        discount: 20,
        isFlatDiscount: true,
        discountAmount: 20,
        note: null,
    );

    return [$order, $customer->fresh()];
}

/**
 * @return array{0: Order, 1: Account}
 */
function subUnitSale(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $unit = Unit::query()->create(['unit_name' => 'Dozon']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Basmati Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'related_by_value' => 12,
        'sale_price' => 650,
        'purchase_cost' => 500,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(2, 0));

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [
            [
                'product_id' => $product->id,
                'main_sub_qty' => 12,
                'qty_in_text' => '1 Dozon',
                'price' => 650,
                'net_amount' => 650,
            ],
            [
                'product_id' => $product->id,
                'main_sub_qty' => 2,
                'qty_in_text' => '2 Pices',
                'price' => 650,
                'net_amount' => 108.33,
            ],
        ],
        payments: [['account_id' => $account->id, 'amount' => 758.33]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $account];
}

/**
 * @return array{0: Order, 1: Customer, 2: Account, 3: Product}
 */
test('a partial return restores the newest purchase slice and its cost', function () {
    [$order, $account, $product, $older, $newer] = twoRateReturnSale($this);
    $detail = $order->details()->firstOrFail();

    $returnList = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 2],
    ], true, 200, $account->id);

    $order->refresh();
    $detail->refresh();

    expect($detail->purchase_detail_allocations)->toBe([
        ['purchase_detail_id' => $older->id, 'quantity' => 6, 'purchase_rate' => 10],
    ])
        ->and($returnList->products()->first()?->purchase_detail_allocations)->toBe([
            ['purchase_detail_id' => $newer->id, 'quantity' => 2, 'purchase_rate' => 20],
        ])
        ->and((int) $newer->fresh()->available_main_sub_qty)->toBe(4)
        ->and((int) $newer->fresh()->sold_main_sub_qty)->toBe(0)
        ->and((int) $older->fresh()->available_main_sub_qty)->toBe(0)
        ->and((int) $older->fresh()->sold_main_sub_qty)->toBe(6)
        ->and((int) $product->inventory()->value('available_stock'))->toBe(4)
        ->and((int) $product->inventory()->value('sold'))->toBe(6)
        ->and($order->purchase_cost)->toBe('60.00');

    $returnList->void();

    $order->refresh();
    $detail->refresh();

    expect($detail->purchase_detail_allocations)->toBe([
        ['purchase_detail_id' => $older->id, 'quantity' => 6, 'purchase_rate' => 10],
        ['purchase_detail_id' => $newer->id, 'quantity' => 2, 'purchase_rate' => 20],
    ])
        ->and((int) $newer->fresh()->available_main_sub_qty)->toBe(2)
        ->and((int) $newer->fresh()->sold_main_sub_qty)->toBe(2)
        ->and((int) $older->fresh()->available_main_sub_qty)->toBe(0)
        ->and((int) $older->fresh()->sold_main_sub_qty)->toBe(6)
        ->and((int) $product->inventory()->value('available_stock'))->toBe(2)
        ->and((int) $product->inventory()->value('sold'))->toBe(8)
        ->and($order->purchase_cost)->toBe('100.00');
});

test('a return after a purchase rate edit keeps the original sale cost', function () {
    [$order, $account, $product, $purchase, $batch] = originalRateSale($this);
    $detail = $order->details()->firstOrFail();

    $purchase->revise([[
        'purchase_detail_id' => $batch->id,
        'product_id' => $product->id,
        'qty_main' => 4,
        'qty_sub' => 0,
        'rate' => 25,
    ]]);

    $returnList = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 2],
    ], true, 200, $account->id);

    $order->refresh();

    expect($order->purchase_cost)->toBe('20.00')
        ->and($batch->fresh()->purchase_rate)->toBe('25.00')
        ->and($detail->fresh()->purchase_detail_allocations)->toBe([
            ['purchase_detail_id' => $batch->id, 'quantity' => 2, 'purchase_rate' => 10],
        ]);

    $returnList->void();

    expect($order->fresh()->purchase_cost)->toBe('40.00')
        ->and($detail->fresh()->purchase_detail_allocations)->toBe([
            ['purchase_detail_id' => $batch->id, 'quantity' => 4, 'purchase_rate' => 10],
        ]);
});

/**
 * @return array{0: Order, 1: Account, 2: Product, 3: Purchase, 4: PurchaseDetail}
 */
function originalRateSale(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $supplier = Supplier::query()->create(['name' => 'Fresh Supply', 'is_default' => false]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 10,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(4, 0));
    $purchase = Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 40,
        'paid' => 40,
        'due' => 0,
        'is_opening' => false,
    ]);
    $batch = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 4,
        'qty_in_text' => '4 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 40,
    ]);

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 4,
            'qty_in_text' => '4 Pices',
            'price' => 100,
            'net_amount' => 400,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 400]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $account, $product, $purchase, $batch];
}

/**
 * @return array{0: Order, 1: Account, 2: Product, 3: PurchaseDetail, 4: PurchaseDetail}
 */
function twoRateReturnSale(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(10, 0));
    $supplier = Supplier::query()->create(['name' => 'Default Supplier']);
    $olderPurchase = Purchase::query()->create([
        'date' => '2026-11-01',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 60,
        'paid' => 60,
        'due' => 0,
        'is_opening' => false,
    ]);
    $newerPurchase = Purchase::query()->create([
        'date' => '2026-11-20',
        'supplier_id' => $supplier->id,
        'bill_no' => 2,
        'payable' => 80,
        'paid' => 80,
        'due' => 0,
        'is_opening' => false,
    ]);
    $older = PurchaseDetail::query()->create([
        'purchase_id' => $olderPurchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 6,
        'qty_in_text' => '6 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 60,
    ]);
    $newer = PurchaseDetail::query()->create([
        'purchase_id' => $newerPurchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 4,
        'qty_in_text' => '4 Pices',
        'purchase_rate' => 20,
        'net_purchase_rate' => 80,
    ]);

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 8,
            'qty_in_text' => '8 Pices',
            'price' => 100,
            'net_amount' => 800,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 800]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $account, $product, $older, $newer];
}

function paidSale(object $test, float $cash, bool $walkIn = false, bool $withBatch = false): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => $walkIn ? 'Walk-in' : 'Karim Mia',
        'is_default' => $walkIn,
        'wallet_balance' => 0,
    ]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(10, 0));

    if ($withBatch) {
        $supplier = Supplier::query()->create(['name' => 'Default Supplier']);
        $purchase = Purchase::query()->create([
            'date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'bill_no' => 1,
            'payable' => 800,
            'paid' => 800,
            'due' => 0,
            'is_opening' => true,
        ]);
        PurchaseDetail::query()->create([
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity_in_sub_units' => 10,
            'qty_in_text' => '10 Pices',
            'purchase_rate' => 80,
            'net_purchase_rate' => 800,
        ]);
    }

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 8,
            'qty_in_text' => '8 Pices',
            'price' => 100,
            'net_amount' => 800,
        ]],
        payments: [['account_id' => $account->id, 'amount' => $cash]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $customer->fresh(), $account->fresh(), $product];
}
