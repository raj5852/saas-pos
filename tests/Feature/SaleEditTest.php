<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\SaleEdit;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\ReturnList;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('the edit page shows the sale and its price', function () {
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
        'main_unit_name' => 'Pices',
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

    $this->get(SaleEdit::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('Edit sale')
        ->assertSee('Karim Mia')
        ->assertSee('Rice')
        ->assertSee('Pices')
        ->assertSee('100.00')
        ->assertSee('12')
        ->assertSee('Update')
        ->assertSee('Are you sure?')
        ->assertSee('Receive')
        ->assertSee('Refund')
        ->assertSee('Add account')
        ->assertSee('A sale can include at most 50 products.');
});

test('a guest is sent to the panel login from the edit page', function () {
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

    config(['app.env' => 'local']);

    $this->get(SaleEdit::getUrl(['order' => $order]))
        ->assertRedirect(route('filament.user.auth.login'));
});

test('raising a paid bill to 1500 receives the extra 500', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 1000);
    $line = saleEditLine($order, $product, 10, 150);

    expect($order->revisionPreview([$line]))->toBe([
        'mode' => 'receive',
        'amount' => 500.0,
        'walkIn' => false,
    ]);

    $order->revise([$line], [
        ['account_id' => $account->id, 'amount' => 500],
    ]);

    $order->refresh();

    expect($order->receivable)->toBe('1500.00')
        ->and($order->paid)->toBe('1500.00')
        ->and($order->due)->toBe('0.00')
        ->and($order->is_paid)->toBeTrue()
        ->and($order->purchase_cost)->toBe('800.00')
        ->and($order->profit)->toBe('700.00')
        ->and($account->fresh()->current_balance)->toBe('2500.00')
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10)
        ->and($product->inventory?->fresh()?->sold)->toBe(10)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Sale)->where('credit', 500)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Receipt)->where('debit', 500)->count())->toBe(1);
});

test('editing a partly paid bill down to 800 leaves the account alone', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 100);
    $line = saleEditLine($order, $product, 10, 80);

    expect($order->revisionPreview([$line]))->toBe([
        'mode' => 'save',
        'amount' => 0.0,
        'walkIn' => false,
    ]);

    $order->revise([$line]);

    $order->refresh();

    expect($order->receivable)->toBe('800.00')
        ->and($order->paid)->toBe('100.00')
        ->and($order->due)->toBe('700.00')
        ->and($order->is_paid)->toBeFalse()
        ->and($account->fresh()->current_balance)->toBe('1100.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Sale)->where('debit', 200)->count())->toBe(1)
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10);
});

test('editing a fully paid bill down to 800 removes the extra 200 from the account', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 1000);
    $line = saleEditLine($order, $product, 10, 80);

    expect($order->revisionPreview([$line]))->toBe([
        'mode' => 'refund',
        'amount' => 200.0,
        'walkIn' => false,
    ]);

    $order->revise([$line], [], $account->id);

    $order->refresh();
    $spent = Transition::query()->where('type', TransitionType::Spent)->first();

    expect($order->receivable)->toBe('800.00')
        ->and($order->paid)->toBe('800.00')
        ->and($order->due)->toBe('0.00')
        ->and($account->fresh()->current_balance)->toBe('1800.00')
        ->and($spent?->amount)->toBe('200.00')
        ->and($spent?->transitionable_id)->toBe($order->id)
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Payment)->where('credit', 200)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Sale)->where('debit', 200)->count())->toBe(1)
        ->and($product->inventory?->fresh()?->sold)->toBe(10);
});

test('a walk-in edit that would leave due is refused', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 1000, true);
    $line = saleEditLine($order, $product, 10, 150);

    expect(fn () => $order->revise([$line], [
        ['account_id' => $account->id, 'amount' => 100],
    ]))->toThrow(InvalidArgumentException::class, 'Walk-in customer does not support due.');

    expect($order->fresh()->receivable)->toBe('1000.00')
        ->and($order->fresh()->paid)->toBe('1000.00')
        ->and($account->fresh()->current_balance)->toBe('2000.00')
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10);
});

test('a sale that already has a return cannot be updated', function () {
    ['order' => $order, 'product' => $product, 'customer' => $customer] = saleEditFixture($this, 1000);

    ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'sale_date' => now()->toDateString(),
        'total' => 10,
    ]);

    expect(fn () => $order->revise([saleEditLine($order, $product, 10, 150)]))->toThrow(
        InvalidArgumentException::class,
        'Cannot update: this sale has a return.',
    );

    expect($order->fresh()->receivable)->toBe('1000.00');
});

test('raising the quantity sells the extra and lowering it puts stock back', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 1000);
    $batch = PurchaseDetail::query()->where('product_id', $product->id)->firstOrFail();

    $order->revise([saleEditLine($order, $product, 12, 100)], [
        ['account_id' => $account->id, 'amount' => 200],
    ]);

    expect($product->inventory?->fresh()?->available_stock)->toBe(8)
        ->and($product->inventory?->fresh()?->sold)->toBe(12)
        ->and((int) $batch->fresh()->available_main_sub_qty)->toBe(8)
        ->and((int) $batch->fresh()->sold_main_sub_qty)->toBe(12)
        ->and($order->fresh()->receivable)->toBe('1200.00')
        ->and($order->fresh()->purchase_cost)->toBe('960.00');

    $order->refresh();
    $order->revise([saleEditLine($order, $product, 8, 100)], [], $account->id);

    expect($product->inventory?->fresh()?->available_stock)->toBe(12)
        ->and($product->inventory?->fresh()?->sold)->toBe(8)
        ->and((int) $batch->fresh()->available_main_sub_qty)->toBe(12)
        ->and((int) $batch->fresh()->sold_main_sub_qty)->toBe(8)
        ->and($order->fresh()->receivable)->toBe('800.00')
        ->and($order->fresh()->paid)->toBe('800.00')
        ->and($order->fresh()->purchase_cost)->toBe('640.00')
        ->and($account->fresh()->current_balance)->toBe('1800.00');
});

test('advance used on the sale goes back before cash leaves the account', function () {
    ['order' => $order, 'product' => $product, 'account' => $account, 'customer' => $customer] = saleEditFixture($this, 800, false, 20, -200, 200);
    $line = saleEditLine($order, $product, 10, 70);

    expect($order->revisionPreview([$line]))->toBe([
        'mode' => 'refund',
        'amount' => 100.0,
        'walkIn' => false,
    ]);

    $order->revise([$line], [], $account->id);

    expect($order->fresh()->receivable)->toBe('700.00')
        ->and($order->fresh()->paid)->toBe('700.00')
        ->and($order->fresh()->due)->toBe('0.00')
        ->and($account->fresh()->current_balance)->toBe('1700.00')
        ->and($customer->fresh()->wallet_balance)->toBe('-200.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->where('amount', 100)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Wallet)->where('debit', 0)->where('credit', 0)->count())->toBe(1);
});

test('a saved sale edit opens the invoice', function () {
    ['order' => $order, 'product' => $product] = saleEditFixture($this, 1000);
    $page = new SaleEdit;
    $page->order = $order;

    expect($page->applyUpdate([saleEditLine($order, $product, 10, 100)]))->toBeNull()
        ->and(\Livewire\store($page)->get('redirect'))->toBe(route('sale-invoice.show', $order));
});

test('a refused sale edit stays on the edit page', function () {
    ['order' => $order, 'product' => $product] = saleEditFixture($this, 1000, false, 12);
    $page = new SaleEdit;
    $page->order = $order;

    expect($page->applyUpdate([saleEditLine($order, $product, 14, 100)]))
        ->toBe('Sale quantity exceeds purchase batch stock.')
        ->and(\Livewire\store($page)->get('redirect'))->toBeNull();
});

test('a quantity above the stock on hand is refused and the draft stays', function () {
    ['order' => $order, 'product' => $product, 'account' => $account] = saleEditFixture($this, 1000, false, 12);

    expect(fn () => $order->revise([saleEditLine($order, $product, 14, 100)]))->toThrow(
        InvalidArgumentException::class,
        'Sale quantity exceeds purchase batch stock.',
    );

    expect($order->fresh()->receivable)->toBe('1000.00')
        ->and($product->inventory?->fresh()?->available_stock)->toBe(2)
        ->and($account->fresh()->current_balance)->toBe('2000.00');
});

test('editing a sale cannot include more than 50 products', function () {
    ['order' => $order, 'product' => $product] = saleEditFixture($this, 1000);

    $lines = array_fill(0, 51, saleEditLine($order, $product, 1, 100));

    expect(fn () => $order->revise($lines))->toThrow(
        InvalidArgumentException::class,
        'A sale can include at most 50 products.',
    );

    expect($order->fresh()->receivable)->toBe('1000.00');
});

test('lowering a sale quantity restores the newest purchase slice and its cost', function () {
    [$order, $account, $product, $older, $newer] = twoRateEditSale($this);

    $order->revise([saleEditLine($order, $product, 6, 100)], [], $account->id);

    $order->refresh();
    $detail = $order->details()->firstOrFail();

    expect($detail->purchase_detail_allocations)->toBe([
        ['purchase_detail_id' => $older->id, 'quantity' => 6, 'purchase_rate' => 10],
    ])
        ->and((int) $newer->fresh()->available_main_sub_qty)->toBe(4)
        ->and((int) $newer->fresh()->sold_main_sub_qty)->toBe(0)
        ->and((int) $older->fresh()->available_main_sub_qty)->toBe(0)
        ->and((int) $older->fresh()->sold_main_sub_qty)->toBe(6)
        ->and((int) $product->inventory()->value('available_stock'))->toBe(4)
        ->and((int) $product->inventory()->value('sold'))->toBe(6)
        ->and($order->purchase_cost)->toBe('60.00');
});

test('lowering a sale quantity after a purchase rate edit keeps the original sale cost', function () {
    [$order, $account, $product, $purchase, $batch] = originalRateEditSale($this);

    $purchase->revise([[
        'purchase_detail_id' => $batch->id,
        'product_id' => $product->id,
        'qty_main' => 4,
        'qty_sub' => 0,
        'rate' => 25,
    ]]);

    $order->revise([saleEditLine($order, $product, 2, 100)], [], $account->id);

    $order->refresh();

    expect($order->purchase_cost)->toBe('20.00')
        ->and($batch->fresh()->purchase_rate)->toBe('25.00')
        ->and($order->details()->firstOrFail()->purchase_detail_allocations)->toBe([
            ['purchase_detail_id' => $batch->id, 'quantity' => 2, 'purchase_rate' => 10],
        ]);
});

/**
 * @return array{0: Order, 1: Account, 2: Product, 3: Purchase, 4: PurchaseDetail}
 */
function originalRateEditSale(object $test): array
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
function twoRateEditSale(object $test): array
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

/**
 * @return array{order: Order, product: Product, account: Account, customer: Customer}
 */
function saleEditFixture(object $test, float $paid, bool $walkIn = false, int $stock = 20, float $walletBalance = 0, float $walletPaid = 0): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => $walkIn ? 'Walk-in' : 'Karim Mia',
        'is_default' => $walkIn,
        'wallet_balance' => $walletBalance,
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
    $product->inventory()->create($product->openingInventoryAttributes($stock, 0));

    $supplier = Supplier::query()->create(['name' => 'Default Supplier']);
    $purchase = Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => $stock * 80,
        'paid' => $stock * 80,
        'due' => 0,
        'is_opening' => true,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => $stock,
        'qty_in_text' => $stock.' Pices',
        'purchase_rate' => 80,
        'net_purchase_rate' => $stock * 80,
    ]);

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 10,
            'qty_in_text' => '10 Pices',
            'price' => 100,
            'net_amount' => 1000,
        ]],
        payments: [
            ['account_id' => $account->id, 'amount' => $paid],
        ],
        walletPaid: $walletPaid,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [
        'order' => $order,
        'product' => $product,
        'account' => $account,
        'customer' => $customer,
    ];
}

/**
 * @return array{order_detail_id: int, product_id: int, qty_main: int, qty_sub: int, price: float}
 */
function saleEditLine(Order $order, Product $product, int $qtyMain, float $price): array
{
    return [
        'order_detail_id' => $order->details()->firstOrFail()->id,
        'product_id' => $product->id,
        'qty_main' => $qtyMain,
        'qty_sub' => 0,
        'price' => $price,
    ];
}
