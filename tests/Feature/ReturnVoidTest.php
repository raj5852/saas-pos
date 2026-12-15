<?php

use App\Enums\CustomerLedgerType;
use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Order;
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

test('voiding a return restores stock cash advance and the sale', function () {
    [$order, $customer, $account, $product, $batch] = returnVoidSale($this);
    $detail = $order->details()->firstOrFail();

    $returnList = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 4],
    ], true, 100, $account->id);

    $returnList->void();

    $order->refresh();
    $allocations = $detail->fresh()->purchase_detail_allocations;

    expect(ReturnList::query()->count())->toBe(0)
        ->and((int) $product->inventory()->value('available_stock'))->toBe(6)
        ->and((int) $product->inventory()->value('sold'))->toBe(4)
        ->and((int) $product->inventory()->value('returned'))->toBe(0)
        ->and((int) $batch->fresh()->available_main_sub_qty)->toBe(6)
        ->and((int) $batch->fresh()->sold_main_sub_qty)->toBe(4)
        ->and($allocations[0]['purchase_detail_id'])->toBe($batch->id)
        ->and($allocations[0]['quantity'])->toBe(4)
        ->and($account->fresh()->current_balance)->toBe('1300.00')
        ->and($customer->fresh()->wallet_balance)->toBe('0.00')
        ->and((float) $order->product_returned)->toBe(0.0)
        ->and((float) $order->due)->toBe(100.0)
        ->and((float) $order->paid)->toBe(300.0)
        ->and($order->is_paid)->toBeFalse()
        ->and((float) $order->purchase_cost)->toBe(320.0)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Return)->where('credit', 400)->count())->toBe(1)
        ->and(CustomerLedger::query()->where('type', CustomerLedgerType::Receipt)->where('debit', 100)->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(1);
});

test('a later return blocks deleting the earlier return', function () {
    [$order, $customer, $account, $product] = returnVoidSale($this);
    $detail = $order->details()->firstOrFail();

    $first = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], false, 0, null);
    $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 1],
    ], false, 0, null);

    $available = (int) $product->inventory()->value('available_stock');

    expect(fn () => $first->void())->toThrow(InvalidArgumentException::class, 'Cannot delete: a later return exists for this sale.');

    expect(ReturnList::query()->count())->toBe(2)
        ->and((int) $product->inventory()->value('available_stock'))->toBe($available)
        ->and($customer->fresh()->wallet_balance)->toBe('-200.00')
        ->and((float) $account->fresh()->current_balance)->toBe(1400.0);
});

test('selling the returned quantity blocks deleting the return', function () {
    [$order, $customer, $account, $product] = returnVoidSale($this);
    $detail = $order->details()->firstOrFail();

    $returnList = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 4],
    ], false, 0, null);

    Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 7,
            'qty_in_text' => '7 Pices',
            'price' => 100,
            'net_amount' => 700,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 700]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    $available = (int) $product->inventory()->value('available_stock');

    expect(fn () => $returnList->void())->toThrow(InvalidArgumentException::class, 'Cannot delete: returned stock has been sold.');

    expect(ReturnList::query()->count())->toBe(1)
        ->and((int) $product->inventory()->value('available_stock'))->toBe($available)
        ->and($customer->fresh()->wallet_balance)->toBe('-400.00');
});

test('deleting a sale after a voided cash return returns the account to its opening balance', function () {
    [$order, $customer, $account] = returnVoidSale($this);
    $detail = $order->details()->firstOrFail();

    $returnList = $order->recordReturn([
        ['order_detail_id' => $detail->id, 'main_sub_qty' => 4],
    ], true, 100, $account->id);

    $returnList->void();
    $order->void();

    expect(Order::query()->count())->toBe(0)
        ->and($account->fresh()->current_balance)->toBe('1000.00')
        ->and((float) $customer->ledgers()->latest('id')->value('balance'))->toBe(0.0);
});

/**
 * @return array{0: Order, 1: Customer, 2: Account, 3: Product, 4: PurchaseDetail}
 */
function returnVoidSale(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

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

    return [$order, $customer->fresh(), $account->fresh(), $product, $batch];
}
