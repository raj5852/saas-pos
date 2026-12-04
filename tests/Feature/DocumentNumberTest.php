<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('deleting a purchase does not reuse its bill number', function () {
    $supplier = documentNumberSupplier($this);

    $first = Purchase::nextBillNo();
    $purchase = Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => $first,
        'payable' => 10,
        'paid' => 10,
        'due' => 0,
    ]);

    $purchase->delete();

    expect(Purchase::nextBillNo())->toBe($first + 1)
        ->and(Setting::current()->last_purchase_bill_no)->toBe($first + 1);
});

test('an existing higher purchase bill is not issued again', function () {
    $supplier = documentNumberSupplier($this);

    Purchase::query()->create([
        'date' => now()->toDateString(),
        'supplier_id' => $supplier->id,
        'bill_no' => 17,
        'payable' => 10,
        'paid' => 10,
        'due' => 0,
    ]);

    expect(Purchase::nextBillNo())->toBe(18);
});

test('deleting a sale does not reuse its invoice number', function () {
    $customer = documentNumberCustomer($this);

    $first = Order::nextInvoiceNo();
    $order = Order::query()->create([
        'customer_id' => $customer->id,
        'invoice_no' => $first,
        'date' => now()->toDateString(),
        'receivable' => 10,
        'paid' => 10,
        'due' => 0,
        'purchase_cost' => 0,
        'profit' => 10,
        'is_paid' => true,
    ]);

    $order->delete();

    expect(Order::nextInvoiceNo())->toBe($first + 1)
        ->and(Setting::current()->last_invoice_no)->toBe($first + 1);
});

function documentNumberSupplier(object $test): Supplier
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    return Supplier::query()->create([
        'name' => 'Karim',
        'wallet_balance' => 0,
    ]);
}

function documentNumberCustomer(object $test): Customer
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    return Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => 0,
    ]);
}
