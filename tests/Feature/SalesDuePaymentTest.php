<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\Sales;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a later payment reduces the due and records the cash on the customer and account', function () {
    [$order, $customer, $bkash] = dueSale($this, wallet: 0, cash: 0);

    $page = new Sales;
    $page->openDuePayment($order);
    $page->payment_date = '2026-11-20';
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '200']], '', false);

    $order->refresh();
    $customer->refresh();
    $bkash->refresh();

    expect((float) $order->paid)->toBe(200.0)
        ->and((float) $order->due)->toBe(300.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($customer->wallet_balance)->toBe('0.00')
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Receipt)->count())->toBe(1)
        ->and((float) $customer->ledgers()->where('type', CustomerLedgerType::Receipt)->value('debit'))->toBe(200.0)
        ->and((float) $bkash->current_balance)->toBe(1200.0)
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(1)
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Receipt)->first()->date->toDateString())->toBe('2026-11-20')
        ->and(Transition::query()->where('type', TransitionType::Received)->first()->date->toDateString())->toBe('2026-11-20')
        ->and($page->showDuePaymentModal)->toBeFalse();
});

test('customer advance pays the rest of the due and records the wallet use', function () {
    [$order, $customer, $bkash] = dueSale($this, wallet: -200, cash: 450);

    expect((float) $order->due)->toBe(50.0)
        ->and($customer->fresh()->wallet_balance)->toBe('-200.00');

    $received = Transition::query()->where('type', TransitionType::Received)->count();

    $page = new Sales;
    $page->due_payment_order_id = $order->id;
    $page->payment_date = now()->toDateString();
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '0']], '50', true);

    $order->refresh();
    $customer->refresh();
    $bkash->refresh();

    $receiptBalance = $customer->ledgers()->where('type', CustomerLedgerType::Receipt)->value('balance');

    expect((float) $order->paid)->toBe(500.0)
        ->and((float) $order->due)->toBe(0.0)
        ->and($order->is_paid)->toBeTrue()
        ->and($customer->wallet_balance)->toBe('-150.00')
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Wallet)->count())->toBe(1)
        ->and((float) $customer->ledgers()->where('type', CustomerLedgerType::Wallet)->value('debit'))->toBe(50.0)
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Wallet)->value('balance'))->toBe($receiptBalance)
        ->and((float) $bkash->current_balance)->toBe(1450.0)
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe($received);
});

test('a due payment above the due is not saved', function () {
    [$order, $customer, $bkash] = dueSale($this, wallet: 0, cash: 0);

    $page = new Sales;
    $page->due_payment_order_id = $order->id;
    $page->payment_date = now()->toDateString();
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '600']], '', false);

    $order->refresh();

    expect((float) $order->due)->toBe(500.0)
        ->and((float) $order->paid)->toBe(0.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($customer->ledgers()->where('type', CustomerLedgerType::Receipt)->count())->toBe(0);
});

/**
 * @return array{0: Order, 1: Customer, 2: Account}
 */
function dueSale(object $test, float $wallet, float $cash): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'wallet_balance' => $wallet,
    ]);
    $customer->recordOpeningLedger();

    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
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
        payments: $cash > 0 ? [['account_id' => $bkash->id, 'amount' => $cash]] : [],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    return [$order, $customer->fresh(), $bkash->fresh()];
}
