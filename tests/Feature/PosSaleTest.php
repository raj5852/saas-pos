<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\Pos;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use App\Services\BulkSmsBdGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;

uses(RefreshDatabase::class);

test('a pos sale splits cash and customer advance and sells stock fifo', function () {
    [$page, $product, $customer, $bkash, $nagad, $older, $newer] = salePage();

    $page->lines[0]['qty_main'] = 8;
    $page->syncLineTotals();
    $page->attemptPayment();
    $page->payment_discount = '20';
    $page->payment_note = 'Shop sale';
    $page->payment_rows = [
        ['account_id' => (string) $bkash->id, 'amount' => '100'],
        ['account_id' => (string) $nagad->id, 'amount' => '50'],
    ];
    $page->use_customer_wallet = true;
    $page->wallet_pay_amount = '40';

    $page->submitOrder(app(BulkSmsBdGateway::class));

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->uuid)->not->toBeEmpty()
        ->and(\Livewire\store($page)->get('redirect'))->toBe(route('sale-invoice.show', $order))
        ->and(session('sale_saved'))->toBe(__('Sale #:invoice saved', ['invoice' => $order->invoice_no]))
        ->and($order->invoice_no)->toBe(1)
        ->and($order->is_flat_discount)->toBeTrue()
        ->and((float) $order->discount)->toBe(20.0)
        ->and((float) $order->discount_amount)->toBe(20.0)
        ->and((float) $order->receivable)->toBe(300.0)
        ->and((float) $order->paid)->toBe(190.0)
        ->and((float) $order->due)->toBe(110.0)
        ->and((float) $order->product_returned)->toBe(0.0)
        ->and((float) $order->purchase_cost)->toBe(100.0)
        ->and((float) $order->profit)->toBe(200.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($page->lines)->toBe([])
        ->and($page->showPaymentModal)->toBeFalse();

    $detail = $order->details()->first();

    expect($detail?->main_sub_qty)->toBe(8)
        ->and($detail?->qty_in_text)->toBe('8 Pices')
        ->and((float) $detail?->price)->toBe(40.0)
        ->and((float) $detail?->net_amount)->toBe(320.0)
        ->and($detail?->purchase_detail_allocations)->toBe([
            ['purchase_detail_id' => $older->id, 'quantity' => 6, 'purchase_rate' => 10],
            ['purchase_detail_id' => $newer->id, 'quantity' => 2, 'purchase_rate' => 20],
        ]);

    $inventory = $product->inventory()->first();

    expect($inventory?->purchased)->toBe(10)
        ->and($inventory?->sold)->toBe(8)
        ->and($inventory?->available_stock)->toBe(2)
        ->and($inventory?->sold_in_text)->toBe('8 Pices')
        ->and($inventory?->available_stock_in_text)->toBe('2 Pices')
        ->and((float) $inventory?->sale_value)->toBe(80.0)
        ->and((float) $inventory?->purchase_value)->toBe(40.0);

    expect($older->fresh()->available_main_sub_qty)->toBe(0)
        ->and($older->fresh()->sold_main_sub_qty)->toBe(6)
        ->and($newer->fresh()->available_main_sub_qty)->toBe(2)
        ->and($newer->fresh()->sold_main_sub_qty)->toBe(2);

    expect($customer->fresh()->wallet_balance)->toBe('-40.00')
        ->and($bkash->fresh()->current_balance)->toBe('1100.00')
        ->and($nagad->fresh()->current_balance)->toBe('550.00')
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(2);

    $ledgers = $customer->ledgers()->orderBy('id')->get();

    expect($ledgers)->toHaveCount(5)
        ->and($ledgers[1]->type)->toBe(CustomerLedgerType::Sale)
        ->and((float) $ledgers[1]->credit)->toBe(300.0)
        ->and($ledgers[1]->particulars())->toBe('Sale #1 — Shop sale')
        ->and($ledgers[2]->type)->toBe(CustomerLedgerType::Receipt)
        ->and((float) $ledgers[2]->debit)->toBe(100.0)
        ->and($ledgers[3]->type)->toBe(CustomerLedgerType::Receipt)
        ->and((float) $ledgers[3]->debit)->toBe(50.0)
        ->and($ledgers[3]->balance)->toBe('70.00')
        ->and($ledgers[4]->type)->toBe(CustomerLedgerType::Wallet)
        ->and((float) $ledgers[4]->debit)->toBe(40.0)
        ->and($ledgers[4]->balance)->toBe('70.00')
        ->and($ledgers[4]->particulars())->toBe('Customer wallet — Shop sale');
});

test('a pos sale stores the date chosen on the pos screen', function () {
    [$page, , $customer, $bkash] = salePage();

    expect($page->sale_date)->toBe(now()->toDateString());

    $page->sale_date = '2026-11-15';
    $page->lines[0]['qty_main'] = 1;
    $page->syncLineTotals();
    $page->attemptPayment();
    $page->payment_rows = [
        ['account_id' => (string) $bkash->id, 'amount' => '40'],
    ];
    $page->submitOrder(app(BulkSmsBdGateway::class));

    $order = Order::query()->first();

    expect($order->date->toDateString())->toBe('2026-11-15')
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Sale)->first()->date->toDateString())->toBe('2026-11-15')
        ->and(Transition::query()->where('type', TransitionType::Received)->first()->date->toDateString())->toBe('2026-11-15');
});

test('a walk in customer sale with due is not saved', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    test()->actingAs($user);

    $walkIn = Customer::query()->create([
        'name' => 'Walk-in customer',
        'wallet_balance' => 0,
        'is_default' => true,
    ]);

    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Lux soap',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 10,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(mainOpening: 5, subOpening: 0));

    $page = new Pos;
    $page->mount();
    $page->appendProductLine($product->id);
    $page->attemptPayment();

    expect($page->customer_id)->toBe($walkIn->id)
        ->and($page->payment_customer_is_default)->toBeTrue();

    $page->payment_rows = [
        ['account_id' => (string) $account->id, 'amount' => '20'],
    ];
    $page->submitOrder(app(BulkSmsBdGateway::class));

    expect(Order::query()->count())->toBe(0)
        ->and($page->showPaymentModal)->toBeTrue()
        ->and($page->lines)->not->toBe([]);
});

test('a customer wallet payment above the advance does not save the sale', function () {
    [$page] = salePage();

    $page->attemptPayment();
    $page->use_customer_wallet = true;
    $page->wallet_pay_amount = '90';

    $page->submitOrder(app(BulkSmsBdGateway::class));

    expect(Order::query()->count())->toBe(0)
        ->and($page->showPaymentModal)->toBeTrue()
        ->and($page->lines)->not->toBe([]);
});

test('a sale quantity above available stock is not saved', function () {
    [$product, $customer] = stockedProduct(available: 2);

    expect(fn () => Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 5,
            'qty_in_text' => '5 Pices',
            'price' => 40,
            'net_amount' => 200,
        ]],
        payments: [],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    ))->toThrow(RuntimeException::class, 'Sale quantity exceeds available stock.');

    expect(Order::query()->count())->toBe(0)
        ->and($product->inventory()->first()?->available_stock)->toBe(2);
});

test('a sale without purchase batches costs the product purchase cost', function () {
    [$product, $customer, $account] = stockedProduct(available: 3, purchaseCost: 10);

    $order = Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 2,
            'qty_in_text' => '2 Pices',
            'price' => 15,
            'net_amount' => 30,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 30]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    expect((float) $order->purchase_cost)->toBe(20.0)
        ->and((float) $order->profit)->toBe(10.0)
        ->and($order->details()->first()?->purchase_detail_allocations)->toBeNull()
        ->and($product->inventory()->first()?->available_stock)->toBe(1)
        ->and((float) $product->inventory()->first()?->purchase_value)->toBe(10.0)
        ->and($customer->fresh()->wallet_balance)->toBe('0.00');
});

/**
 * @return array{0: Pos, 1: Product, 2: Customer, 3: Account, 4: Account, 5: PurchaseDetail, 6: PurchaseDetail}
 */
test('the pos page limits quantity and payment amounts', function () {
    salePage();

    $this->get(Pos::getUrl())
        ->assertOk()
        ->assertSee('max="999999"', false)
        ->assertSee('max="9999999999.99"', false)
        ->assertSee('Search customer...', false)
        ->assertSee('Searching…', false)
        ->assertDontSee('searchCustomers', false)
        ->assertSee("\$entangle('barcodeInput', false)", false)
        ->assertDontSee("\$entangle('barcodeInput', true)", false);
});

test('a pos quantity of zero stays zero and is not sold', function () {
    [$page] = salePage();

    $page->lines[0]['qty_main'] = 0;

    expect($page->syncLineTotals())->toBe('Enter a valid quantity')
        ->and($page->lines[0]['qty_main'])->toBe(0)
        ->and(Order::query()->count())->toBe(0);
});

test('a pos quantity above stock stays as entered and is refused', function () {
    [$page] = salePage();

    $page->lines[0]['qty_main'] = 11;

    expect($page->syncLineTotals())->toBe('Sale quantity exceeds available stock.')
        ->and($page->lines[0]['qty_main'])->toBe(11)
        ->and(Order::query()->count())->toBe(0);
});

test('a pos rate that is not a number is refused without becoming zero', function () {
    [$page] = salePage();

    $page->lines[0]['rate'] = 'nope';

    expect($page->syncLineTotals())->toBe('Enter a valid amount')
        ->and($page->lines[0]['rate'])->toBe('nope');
});

test('a sale with an invalid price is refused as an amount', function () {
    [$product, $customer, $account] = stockedProduct(available: 2);

    expect(fn () => Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => -1,
            'net_amount' => 15,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 15]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'Enter a valid amount');

    expect(Order::query()->count())->toBe(0);
});

test('a sale cannot include more than 50 products', function () {
    [$page, $product] = salePage();
    $existing = $page->lines[0];
    $lines = [$existing];

    for ($index = 0; $index < 49; $index++) {
        $lines[] = [
            'product_id' => 100_000 + $index,
            'quantity_in_sub_units' => 1,
        ];
    }

    $page->lines = $lines;

    $extra = Product::query()->create([
        'product_name' => 'Extra soap',
        'category_id' => $product->category_id,
        'unit_id' => $product->unit_id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 0,
    ]);
    $extra->inventory()->create($extra->openingInventoryAttributes(mainOpening: 5, subOpening: 0));

    $page->appendProductLine($extra->id);

    expect($page->lines)->toHaveCount(50);

    $page->appendProductLine($product->id);

    expect($page->lines[0]['qty_main'])->toBe(2);

    expect(fn () => Order::record(
        customer: Customer::query()->findOrFail($page->customer_id),
        date: now()->toDateString(),
        lines: array_fill(0, 51, [
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 40,
            'net_amount' => 40,
        ]),
        payments: [],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'A sale can include at most 50 products.');
});

function salePage(): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    test()->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim Store',
        'phone' => '01712223344',
        'wallet_balance' => -80,
        'is_default' => false,
    ]);
    $customer->recordOpeningLedger();

    $supplier = Supplier::query()->create(['name' => 'Default Supplier']);
    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
    $nagad = Account::query()->create(['name' => 'Nagad', 'opening_balance' => 500]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Lux soap',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 0,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(mainOpening: 10, subOpening: 0));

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

    $page = new Pos;
    $page->mount();
    $page->customer_id = $customer->id;
    $page->selectedCustomerName = $customer->name;
    $page->appendProductLine($product->id);

    return [$page, $product, $customer, $bkash, $nagad, $older, $newer];
}

/**
 * @return array{0: Product, 1: Customer, 2: Account}
 */
function stockedProduct(int $available, float $purchaseCost = 0): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    test()->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 0,
        'is_default' => false,
    ]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 0]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Lux soap',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15,
        'purchase_cost' => $purchaseCost,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(mainOpening: $available, subOpening: 0));

    return [$product, $customer, $account];
}
