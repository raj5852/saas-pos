<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('voiding a sale restores stock accounts and advance and appends customer ledger reversals', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'wallet_balance' => -150,
    ]);
    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
    $nagad = Account::query()->create(['name' => 'Nagad', 'opening_balance' => 1000]);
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
    $purchase = Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 800,
        'paid' => 800,
        'due' => 0,
        'is_opening' => true,
    ]);
    $batch = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 10,
        'qty_in_text' => '10 Pices',
        'purchase_rate' => 80,
        'net_purchase_rate' => 800,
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
        payments: [
            ['account_id' => $bkash->id, 'amount' => 200],
            ['account_id' => $nagad->id, 'amount' => 150],
        ],
        walletPaid: 100,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: 'Split bill',
    );

    $order->payDue(
        payments: [['account_id' => $bkash->id, 'amount' => 200]],
        walletPaid: 50,
        date: now()->toDateString(),
        note: 'Due payment',
    );

    $order->void();

    $inventory = $product->inventory?->fresh();
    $walletRestore = CustomerLedger::query()
        ->where('type', CustomerLedgerType::Wallet)
        ->where('debit', 0)
        ->where('credit', 0)
        ->first();

    expect(Order::query()->count())->toBe(0)
        ->and(OrderDetail::query()->count())->toBe(0)
        ->and($inventory?->available_stock)->toBe(10)
        ->and($inventory?->sold)->toBe(0)
        ->and($inventory?->returned)->toBe(0)
        ->and((float) $inventory?->sale_value)->toBe(1000.0)
        ->and((float) $inventory?->purchase_value)->toBe(800.0)
        ->and((int) $batch->fresh()->available_main_sub_qty)->toBe(10)
        ->and((int) $batch->fresh()->sold_main_sub_qty)->toBe(0)
        ->and($customer->fresh()->wallet_balance)->toBe('-150.00')
        ->and($bkash->fresh()->current_balance)->toBe('1000.00')
        ->and($nagad->fresh()->current_balance)->toBe('1000.00')
        ->and(Transition::query()->where('type', TransitionType::Received)->where('transitionable_type', $order->getMorphClass())->count())->toBe(0)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Sale)->where('debit', 800)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Payment)->pluck('credit')->map(fn ($credit): float => (float) $credit)->all())->toEqualCanonicalizing([200.0, 150.0, 200.0])
        ->and($walletRestore?->note)->toContain('Sale #'.$order->invoice_no)
        ->and((float) $walletRestore?->balance)->toBe(0.0);
});

test('a sale that already has a return cannot be voided', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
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
    $batch = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 10,
        'qty_in_text' => '10 Pices',
        'purchase_rate' => 80,
        'net_purchase_rate' => 800,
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

    $order->recordReturn(
        lines: [[
            'order_detail_id' => $order->details()->value('id'),
            'main_sub_qty' => 1,
        ]],
        refundCash: false,
        cashAmount: 0,
        accountId: null,
    );

    $inventory = $product->inventory?->fresh();
    $available = $inventory?->available_stock;
    $sold = $inventory?->sold;
    $wallet = $customer->fresh()->wallet_balance;

    expect(fn () => $order->void())->toThrow(InvalidArgumentException::class, 'Cannot delete: this sale has a return.');

    expect(Order::query()->count())->toBe(1)
        ->and($wallet)->toBe('-100.00')
        ->and($product->inventory?->fresh()->available_stock)->toBe($available)
        ->and($product->inventory?->fresh()->sold)->toBe($sold)
        ->and($customer->fresh()->wallet_balance)->toBe($wallet)
        ->and($account->fresh()->current_balance)->toBe('1800.00')
        ->and((int) $batch->fresh()->available_main_sub_qty)->toBe(3);
});

test('deleting a sale after a cash refund returns the account to its opening balance', function () {
    [$order, $customer, $account] = voidableSale($this, cash: 1000, walletBalance: 0, walletPaid: 0);

    $order->revise([[
        'order_detail_id' => $order->details()->firstOrFail()->id,
        'product_id' => $order->details()->firstOrFail()->product_id,
        'qty_main' => 6,
        'qty_sub' => 0,
        'price' => 100,
    ]], [], $account->id);

    $order->void();

    expect(Order::query()->count())->toBe(0)
        ->and($account->fresh()->current_balance)->toBe('1000.00')
        ->and((float) $customer->ledgers()->latest('id')->value('balance'))->toBe(0.0);
});

test('deleting a sale does not restore advance that the edit already returned', function () {
    [$order, $customer, $account] = voidableSale($this, cash: 800, walletBalance: -200, walletPaid: 200);

    $order->revise([[
        'order_detail_id' => $order->details()->firstOrFail()->id,
        'product_id' => $order->details()->firstOrFail()->product_id,
        'qty_main' => 10,
        'qty_sub' => 0,
        'price' => 70,
    ]], [], $account->id);

    expect($customer->fresh()->wallet_balance)->toBe('-200.00');

    $order->void();

    expect($customer->fresh()->wallet_balance)->toBe('-200.00')
        ->and($account->fresh()->current_balance)->toBe('1000.00')
        ->and((float) $customer->ledgers()->latest('id')->value('balance'))->toBe(0.0);
});

/**
 * @return array{0: Order, 1: Customer, 2: Account}
 */
function voidableSale(object $test, float $cash, float $walletBalance, float $walletPaid): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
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
    $product->inventory()->create($product->openingInventoryAttributes(10, 0));
    $supplier = Supplier::query()->create(['name' => 'Fresh Supply', 'is_default' => false]);
    $purchase = Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 800,
        'paid' => 800,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 10,
        'qty_in_text' => '10 Pices',
        'purchase_rate' => 80,
        'net_purchase_rate' => 800,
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
        payments: [['account_id' => $account->id, 'amount' => $cash]],
        walletPaid: $walletPaid,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $customer, $account];
}
