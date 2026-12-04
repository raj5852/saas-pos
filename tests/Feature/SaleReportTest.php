<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\SaleReport;
use App\Filament\Pages\Sales;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnList;
use App\Models\ReturnListProduct;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('a sale report lists cash and wallet payments and hides returns when the sale has none', function () {
    [$order] = reportedSale($this);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertSee('Show report')
        ->assertSee(SaleReport::getUrl(['order' => $order]), false);

    $this->get(SaleReport::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('Invoice 1')
        ->assertSee('Karim Mia')
        ->assertSee('Payment')
        ->assertSee('Sale Due')
        ->assertSee('350.00')
        ->assertSee('Add payment')
        ->assertSee('id="add-sale-payment"', false)
        ->assertDontSee('id="add-sale-payment" disabled', false)
        ->assertSee('Nov 29, 2026')
        ->assertSee('Nov 30, 2026')
        ->assertSee('200.00')
        ->assertSee('100.00')
        ->assertSee('150.00')
        ->assertSee('Delete')
        ->assertSee('Sales')
        ->assertDontSee('Unit Price');

    $page = new SaleReport;
    $page->mount($order);
    $page->openSalePayment();

    expect($page->showDuePaymentModal)->toBeTrue()
        ->and($page->due_payment_total)->toBe(350.0);
});

test('a sale report lists returned products when the sale has a return', function () {
    [$order, , , $product] = reportedSale($this);
    $dozen = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $product->category_id,
        'unit_id' => $product->unit_id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'related_by_value' => 12,
        'sale_price' => 120,
        'purchase_cost' => 80,
    ]);
    $return = ReturnList::query()->create([
        'order_id' => $order->id,
        'customer_id' => $order->customer_id,
        'sale_date' => '2026-11-29',
        'discount' => 0,
        'total' => 190,
        'cash_refunded' => 0,
        'wallet_amount' => 0,
    ]);
    $detailId = $order->details()->value('id');

    ReturnListProduct::query()->create([
        'return_list_id' => $return->id,
        'product_id' => $product->id,
        'order_detail_id' => $detailId,
        'main_sub_unit' => 2,
        'total_in_text' => '2 Pices',
        'amount' => 50,
        'purchase_detail_allocations' => [],
    ]);
    ReturnListProduct::query()->create([
        'return_list_id' => $return->id,
        'product_id' => $dozen->id,
        'order_detail_id' => $detailId,
        'main_sub_unit' => 14,
        'total_in_text' => '1 Dozon 2 Pices',
        'amount' => 140,
        'purchase_detail_allocations' => [],
    ]);

    config(['app.env' => 'local']);

    $this->get(SaleReport::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('Returns')
        ->assertSee('Rice')
        ->assertSee('2 Pices')
        ->assertSee('25.00')
        ->assertSee('50.00')
        ->assertSee('Oil')
        ->assertSee('1 Dozon 2 Pices')
        ->assertSee('120.00')
        ->assertSee('140.00')
        ->assertSeeInOrder(['Rice', 'Oil']);
});

test('deleting a cash payment reverses that receipt only', function () {
    [$order, $customer, $account] = reportedSale($this);
    $cash = Transition::query()
        ->where('transitionable_id', $order->id)
        ->where('amount', 200)
        ->firstOrFail();

    $page = new SaleReport;
    $page->mount($order);
    $page->deletePayment('cash', $cash->id);

    $order->refresh();
    $customer->refresh();

    expect((float) $order->paid)->toBe(250.0)
        ->and((float) $order->due)->toBe(550.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($account->fresh()->current_balance)->toBe('1150.00')
        ->and(Transition::query()->whereKey($cash->id)->exists())->toBeFalse()
        ->and(Transition::query()->where('amount', 150)->exists())->toBeTrue()
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Receipt)->where('debit', 200)->exists())->toBeTrue()
        ->and((float) CustomerLedger::query()->where('type', CustomerLedgerType::Payment)->value('credit'))->toBe(200.0)
        ->and($customer->wallet_balance)->toBe('-50.00');
});

test('deleting a wallet payment puts the advance back', function () {
    [$order, $customer, $account] = reportedSale($this);
    $wallet = CustomerLedger::query()
        ->where('type', CustomerLedgerType::Wallet)
        ->where('debit', 100)
        ->firstOrFail();

    $page = new SaleReport;
    $page->mount($order);
    $page->deletePayment('wallet', $wallet->id);

    $order->refresh();
    $customer->refresh();
    $note = CustomerLedger::query()
        ->where('type', CustomerLedgerType::Wallet)
        ->where('debit', 0)
        ->where('credit', 0)
        ->first();

    expect((float) $order->paid)->toBe(350.0)
        ->and((float) $order->due)->toBe(450.0)
        ->and($order->is_paid)->toBeFalse()
        ->and($customer->wallet_balance)->toBe('-150.00')
        ->and($account->fresh()->current_balance)->toBe('1350.00')
        ->and(CustomerLedger::query()->whereKey($wallet->id)->where('debit', 100)->exists())->toBeTrue()
        ->and($note?->note)->toContain('Sale #'.$order->invoice_no)
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(2);
});

test('a payment on a sale that has a return stays in place', function () {
    [$order, $customer, $account] = reportedSale($this);
    $order->recordReturn([
        ['order_detail_id' => $order->details()->value('id'), 'main_sub_qty' => 1],
    ], false, 0, null);
    $paid = (float) $order->fresh()->paid;
    $cash = Transition::query()->where('amount', 200)->firstOrFail();

    expect(fn () => $order->voidPayment('cash', $cash->id))
        ->toThrow(InvalidArgumentException::class, 'Cannot delete: this sale has a return.');

    $page = new SaleReport;
    $page->mount($order->fresh());
    $page->deletePayment('cash', $cash->id);

    expect((float) $order->fresh()->paid)->toBe($paid)
        ->and(Transition::query()->whereKey($cash->id)->exists())->toBeTrue()
        ->and($customer->fresh()->wallet_balance)->toBe('-50.00')
        ->and($account->fresh()->current_balance)->toBe('1350.00');
});

test('a walk-in payment cannot be deleted', function () {
    [$order, $customer, $account] = reportedSale($this, walkIn: true);
    $cash = Transition::query()->where('type', TransitionType::Received)->firstOrFail();

    expect(fn () => $order->voidPayment('cash', $cash->id))
        ->toThrow(InvalidArgumentException::class, 'Walk-in customer does not support due.');

    $page = new SaleReport;
    $page->mount($order);
    $page->openSalePayment();

    expect($page->showDuePaymentModal)->toBeFalse();

    $page->deletePayment('cash', $cash->id);

    config(['app.env' => 'local']);

    $this->get(SaleReport::getUrl(['order' => $order]))
        ->assertOk()
        ->assertSee('Sale Due')
        ->assertSee('id="add-sale-payment" disabled', false);

    expect((float) $order->fresh()->paid)->toBe(800.0)
        ->and((float) $order->fresh()->due)->toBe(0.0)
        ->and(Transition::query()->whereKey($cash->id)->exists())->toBeTrue()
        ->and($customer->fresh()->is_default)->toBeTrue()
        ->and($account->fresh()->current_balance)->toBe('1800.00');
});

test('a sale report from another shop is not found', function () {
    [$order] = reportedSale($this);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);
    config(['app.env' => 'local']);

    $this->get(SaleReport::getUrl(['order' => $order]))
        ->assertNotFound();
});

/**
 * @return array{0: Order, 1: Customer, 2: Account, 3: Product}
 */
function reportedSale(object $test, bool $walkIn = false): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $customer = Customer::query()->create([
        'name' => $walkIn ? 'Default Customer' : 'Karim Mia',
        'wallet_balance' => $walkIn ? 0 : -150,
        'is_default' => $walkIn,
    ]);
    $account = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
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
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 8,
            'qty_in_text' => '8 Pices',
            'price' => 100,
            'net_amount' => 800,
        ]],
        payments: [['account_id' => $account->id, 'amount' => $walkIn ? 800 : 200]],
        walletPaid: $walkIn ? 0 : 100,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    if (! $walkIn) {
        $order->payDue(
            payments: [['account_id' => $account->id, 'amount' => 150]],
            walletPaid: 0,
            date: '2026-11-30',
            note: 'Due payment',
        );
    }

    return [$order->fresh(), $customer->fresh(), $account->fresh(), $product];
}
