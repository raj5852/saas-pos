<?php

use App\Filament\Pages\Pos;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Setting;
use App\Models\SmsRecord;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BulkSmsBdGateway;
use App\Services\OrderSmsTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function configureBulkSmsBdForPosOrderSmsTests(): void
{
    config([
        'services.bulksmsbd.url' => 'http://bulksmsbd.net/api/smsapi',
        'services.bulksmsbd.api_key' => 'test-api-key',
        'services.bulksmsbd.sender_id' => 'TESTID',
    ]);
}

/**
 * @return array{0: Pos, 1: Customer, 2: Account}
 */
function posOrderSmsPage(): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    test()->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim Store',
        'phone' => '01711111111',
        'wallet_balance' => 0,
        'is_default' => false,
    ]);
    $customer->recordOpeningLedger();

    $supplier = Supplier::query()->create(['name' => 'Default Supplier']);
    $cash = Account::query()->create(['name' => 'Cash', 'opening_balance' => 1000]);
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

    $purchase = Purchase::query()->create([
        'date' => '2026-11-01',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 50,
        'paid' => 50,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 5,
        'qty_in_text' => '5 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 50,
    ]);

    $setting = Setting::current();
    $setting->company_name = 'Demo Store';
    $setting->order_sms_template = OrderSmsTemplate::defaultTemplate();
    $setting->sms_count = 10;
    $setting->save();

    $page = new Pos;
    $page->mount();
    $page->customer_id = $customer->id;
    $page->selectedCustomerName = $customer->name;
    $page->appendProductLine($product->id);

    return [$page, $customer, $cash];
}

test('walk-in customer cannot send order sms even when send flag is set', function () {
    configureBulkSmsBdForPosOrderSmsTests();

    Http::fake();

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Customer::query()->create([
        'name' => 'Walk-in customer',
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

    expect($page->payment_customer_can_send_sms)->toBeFalse();

    $page->send_order_sms = true;
    $page->payment_rows = [
        ['account_id' => (string) $account->id, 'amount' => '40'],
    ];
    $page->submitOrder(app(BulkSmsBdGateway::class));

    Http::assertNothingSent();
    expect(SmsRecord::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(1);
});

test('pos sale sends order sms when checkbox is enabled', function () {
    configureBulkSmsBdForPosOrderSmsTests();

    Http::fake([
        'bulksmsbd.net/api/smsapi' => Http::response(['response_code' => 202, 'success_message' => 'OK'], 200),
    ]);

    [$page, $customer, $cash] = posOrderSmsPage();

    $page->lines[0]['qty_main'] = 1;
    $page->syncLineTotals();
    $page->attemptPayment();

    expect($page->payment_customer_can_send_sms)->toBeTrue();

    $page->send_order_sms = true;
    $page->payment_rows = [
        ['account_id' => (string) $cash->id, 'amount' => '40'],
    ];

    $page->submitOrder(app(BulkSmsBdGateway::class));

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and(SmsRecord::query()->count())->toBe(1);

    $record = SmsRecord::query()->first();

    expect($record?->customer_id)->toBe($customer->id)
        ->and($record?->body)->toContain('Rahim Store')
        ->and($record?->body)->toContain('Bill No: 1')
        ->and($record?->body)->toContain('40.00');

    Http::assertSentCount(1);

    expect((int) Setting::current()->fresh()->sms_count)->toBe(9);
});

test('pos sale is saved but order sms is skipped when sms balance is insufficient', function () {
    configureBulkSmsBdForPosOrderSmsTests();

    Http::fake();

    [$page, , $cash] = posOrderSmsPage();

    $setting = Setting::current();
    $setting->sms_count = 0;
    $setting->save();

    $page->lines[0]['qty_main'] = 1;
    $page->syncLineTotals();
    $page->attemptPayment();
    $page->send_order_sms = true;
    $page->payment_rows = [
        ['account_id' => (string) $cash->id, 'amount' => '40'],
    ];

    $page->submitOrder(app(BulkSmsBdGateway::class));

    expect(Order::query()->count())->toBe(1)
        ->and(SmsRecord::query()->count())->toBe(0)
        ->and($page->showPaymentModal)->toBeFalse()
        ->and($page->lines)->toBe([])
        ->and(session('sale_sms_not_sent'))->toBe(__('SMS not sent because :reason.', ['reason' => __('Not enough SMS balance.')]));

    Http::assertNothingSent();
});
