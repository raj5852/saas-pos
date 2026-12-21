<?php

use App\Enums\CustomerLedgerType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a sale invoice shows the save confirmation flash once', function () {
    $order = saleInvoice();
    $message = __('Sale #:invoice saved', ['invoice' => $order->invoice_no]);

    $this->withSession(['sale_saved' => $message])
        ->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee($message, false);
});

test('a sale invoice shows the order sms failure flash', function () {
    $order = saleInvoice();
    $message = __('SMS not sent because :reason.', ['reason' => __('Not enough SMS balance.')]);

    $this->withSession(['sale_sms_not_sent' => $message])
        ->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee(__('SMS not sent'), false)
        ->assertSee($message, false);
});

test('a sale invoice uses the a4 layout and the sale totals', function () {
    $order = saleInvoice();

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee('Demo Shop')
        ->assertSee('Karim Store')
        ->assertSee('Station Road')
        ->assertSee('01711-000000')
        ->assertSee('Rice')
        ->assertSee('8 Pices')
        ->assertSee('40.00 Tk')
        ->assertSee('320.00 Tk')
        ->assertSee('>1<', false)
        ->assertSee('29 Nov 2026')
        ->assertSee('>Total:</td>', false)
        ->assertSee('Discount')
        ->assertSee('20.00 Tk')
        ->assertSee('Grand Total')
        ->assertSee('300.00 Tk')
        ->assertSee('Total Paid')
        ->assertSee('190.00 Tk')
        ->assertDontSee('Previous Returned')
        ->assertDontSee('50.00 Tk')
        ->assertSee('Total Due')
        ->assertSee('60.00 Tk')
        ->assertSee('In Word:')
        ->assertSee('Three hundred Taka only')
        ->assertSee('Note:')
        ->assertSee('Shop sale')
        ->assertSee("Customer's Signature")
        ->assertSee('Authorized Signature', false)
        ->assertSee('New Sale')
        ->assertSee('Sales List')
        ->assertSee('Chalan Print')
        ->assertSee(route('sale-chalan.show', $order), false)
        ->assertDontSee('Sample items');
});

test('a sale invoice shows previous due current due returned and customer total due', function () {
    $first = saleInvoice(receivable: 200, due: 100);
    $customer = $first->customer;
    $customer->update(['wallet_balance' => 0]);

    $second = Order::query()->create([
        'date' => '2026-11-30',
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'discount' => 0,
        'is_flat_discount' => true,
        'discount_amount' => 0,
        'receivable' => 300,
        'paid' => 190,
        'product_returned' => 50,
        'due' => 60,
        'purchase_cost' => 100,
        'profit' => 200,
        'is_paid' => false,
    ]);

    OrderDetail::query()->create([
        'order_id' => $second->id,
        'product_id' => $first->details()->first()->product_id,
        'main_sub_qty' => 8,
        'qty_in_text' => '8 Pices',
        'price' => 40,
        'net_amount' => 320,
    ]);

    $this->get(route('sale-invoice.show', $second))
        ->assertOk()
        ->assertSee('Previous Due')
        ->assertSee('Current Due')
        ->assertSee('Returned')
        ->assertSee('50.00 Tk')
        ->assertSee('Total Due')
        ->assertSee('160.00 Tk');
});

test('a sale invoice omits discount when the sale has no discount', function () {
    $order = saleInvoice(receivable: 300, due: 60);
    $order->update([
        'discount' => 0,
        'discount_amount' => 0,
        'receivable' => 300,
        'paid' => 240,
    ]);

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee('Grand Total')
        ->assertDontSee('>Discount:</td>', false);
});

test('a sale invoice omits previous and current due when the customer had no earlier balance', function () {
    $order = saleInvoice(receivable: 300, due: 60);

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertDontSee('Previous Due')
        ->assertDontSee('Current Due')
        ->assertSee('Total Due')
        ->assertSee('60.00 Tk');
});

test('a sale invoice spells paisa in the grand total', function () {
    $order = saleInvoice(receivable: 300.5, due: 60.5);

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee('Three hundred Taka and fifty Paisa only');
});

test('a sale invoice is hidden from another tenant', function () {
    $order = saleInvoice();
    $otherTenant = Tenant::query()->create(['name' => 'Other']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser)
        ->get(route('sale-invoice.show', $order))
        ->assertNotFound();
});

test('a sale invoice uses the pos layout when invoice design is pos printer', function () {
    $order = saleInvoice();

    Setting::current()->update([
        'invoice_design' => InvoiceDesign::PosPrinter,
    ]);

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee('Sale Invoice', false)
        ->assertSee('w-[80mm]', false)
        ->assertSee('Customer', false)
        ->assertSee('Demo Shop')
        ->assertSee('Karim Store')
        ->assertSee('Rice')
        ->assertSee('Grand Total')
        ->assertDontSee('Previous Returned')
        ->assertSee('Total Due')
        ->assertSee('In Word:')
        ->assertSee("Customer's Signature")
        ->assertSee('Chalan Print')
        ->assertDontSee('Client Name')
        ->assertDontSee('Net.A')
        ->assertDontSee('Purchase Invoice');
});

test('a guest is sent to the panel login before a sale invoice', function () {
    $order = saleInvoice();

    auth()->logout();

    $this->get(route('sale-invoice.show', $order))
        ->assertRedirect(route('filament.user.auth.login'));
});

test('a sale chalan lists the products and quantities without prices', function () {
    $order = saleInvoice();

    $this->get(route('sale-chalan.show', $order))
        ->assertOk()
        ->assertSee('Chalan')
        ->assertSee('Demo Shop')
        ->assertSee('Bill No:')
        ->assertSee('Karim Store')
        ->assertSee('Station Road')
        ->assertSee('01711-000000')
        ->assertSee('Rice')
        ->assertSee('8 Pices')
        ->assertSee('Quantity')
        ->assertSee('Received by')
        ->assertSee('Sales List')
        ->assertSee(route('sale-invoice.show', $order), false)
        ->assertDontSee('40.00')
        ->assertDontSee('Tk')
        ->assertDontSee('Discount')
        ->assertDontSee('Grand Total')
        ->assertDontSee('In Word');
});

test('a sale chalan uses the receipt layout when invoice design is pos printer', function () {
    $order = saleInvoice();

    Setting::current()->update([
        'invoice_design' => InvoiceDesign::PosPrinter,
    ]);

    $this->get(route('sale-chalan.show', $order))
        ->assertOk()
        ->assertSee('w-[80mm]', false)
        ->assertSee('Rice')
        ->assertSee('8 Pices')
        ->assertDontSee('40.00')
        ->assertDontSee('min-h-[297mm]', false);
});

test('a sale invoice and chalan show the sold line imeis', function () {
    $order = saleInvoice();
    $detail = $order->details()->firstOrFail();
    $purchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => Supplier::query()->create(['name' => 'Phone Supplier'])->id,
        'bill_no' => 9,
        'payable' => 0,
        'paid' => 0,
        'due' => 0,
        'is_opening' => false,
    ]);
    $purchaseDetail = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $detail->product_id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 20,
        'net_purchase_rate' => 20,
    ]);
    ProductImei::query()->create([
        'product_id' => $detail->product_id,
        'imei' => '111111111111111',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $purchaseDetail->id,
        'is_sold' => true,
        'order_id' => $order->id,
        'order_detail_id' => $detail->id,
    ]);

    $this->get(route('sale-invoice.show', $order))
        ->assertOk()
        ->assertSee('111111111111111');

    $this->get(route('sale-chalan.show', $order))
        ->assertOk()
        ->assertSee('111111111111111');
});

test('a sale chalan is hidden from another tenant', function () {
    $order = saleInvoice();
    $otherTenant = Tenant::query()->create(['name' => 'Other']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser)
        ->get(route('sale-chalan.show', $order))
        ->assertNotFound();
});

test('a guest is sent to the panel login before a sale chalan', function () {
    $order = saleInvoice();

    auth()->logout();

    $this->get(route('sale-chalan.show', $order))
        ->assertRedirect(route('filament.user.auth.login'));
});

function saleInvoice(float $receivable = 300, float $due = 60): Order
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    test()->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'currency' => 'Tk',
        'invoice_logo_type' => InvoiceLogoType::Name,
    ]);

    $customer = Customer::query()->create([
        'name' => 'Karim Store',
        'address' => 'Station Road',
        'phone' => '01711-000000',
    ]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 40,
        'purchase_cost' => 20,
    ]);

    $order = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'discount' => 20,
        'is_flat_discount' => true,
        'discount_amount' => 20,
        'receivable' => $receivable,
        'paid' => 190,
        'product_returned' => 0,
        'due' => $due,
        'purchase_cost' => 100,
        'profit' => 200,
        'is_paid' => false,
    ]);

    OrderDetail::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'main_sub_qty' => 8,
        'qty_in_text' => '8 Pices',
        'price' => 40,
        'net_amount' => 320,
    ]);

    CustomerLedger::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'type' => CustomerLedgerType::Sale,
        'debit' => 0,
        'credit' => $receivable,
        'note' => 'Shop sale',
        'ledgerable_type' => $order->getMorphClass(),
        'ledgerable_id' => $order->id,
    ]);

    return $order;
}
