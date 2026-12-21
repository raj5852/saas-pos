<?php

use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Models\Category;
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

test('a purchase invoice shows the save confirmation flash once', function () {
    $purchase = purchaseInvoice();
    $message = __('Purchase #:bill saved', ['bill' => $purchase->bill_no]);

    $this->withSession(['purchase_saved' => $message])
        ->get(route('a4-invoice.show', $purchase))
        ->assertOk()
        ->assertSee($message, false);
});

test('a purchase invoice uses the a4 layout and the purchase uuid', function () {
    $purchase = purchaseInvoice();

    $this->get(route('a4-invoice.show', $purchase))
        ->assertOk()
        ->assertSee('Demo Shop')
        ->assertSee('Rahim Traders')
        ->assertSee('Station Road')
        ->assertSee('Rice')
        ->assertSee('5 Pices')
        ->assertSee('500.00 Tk')
        ->assertSee('>1<', false)
        ->assertSee('29 Nov 2026')
        ->assertSee('Grand Total')
        ->assertSee('Paid:')
        ->assertSee('Due:')
        ->assertDontSee('Discount')
        ->assertDontSee('Total Paid')
        ->assertDontSee('Previous Returned')
        ->assertDontSee('Total Due')
        ->assertSee('Note:')
        ->assertDontSee('In Word')
        ->assertDontSee('Five hundred Taka only')
        ->assertDontSee("Customer's Signature")
        ->assertDontSee('Authorized Signature')
        ->assertDontSee('Chalan Print')
        ->assertDontSee('border-t border-stone-200', false)
        ->assertDontSee('Sample items');
});

test('a purchase invoice is hidden from another tenant', function () {
    $purchase = purchaseInvoice();
    $otherTenant = Tenant::query()->create(['name' => 'Other']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser)
        ->get(route('a4-invoice.show', $purchase))
        ->assertNotFound();
});

test('a purchase invoice uses the pos layout when invoice design is pos printer', function () {
    $purchase = purchaseInvoice();

    Setting::current()->update([
        'invoice_design' => InvoiceDesign::PosPrinter,
    ]);

    $this->get(route('a4-invoice.show', $purchase))
        ->assertOk()
        ->assertSee('Purchase Invoice', false)
        ->assertSee('w-[80mm]', false)
        ->assertSee('Demo Shop')
        ->assertSee('Rahim Traders')
        ->assertSee('Rice')
        ->assertSee('Grand Total')
        ->assertSee('Due')
        ->assertDontSee('Client Name')
        ->assertDontSee('Net.A');
});

test('a purchase invoice shows the line imeis', function () {
    $purchase = purchaseInvoice();
    $detail = $purchase->details()->firstOrFail();
    ProductImei::query()->create([
        'product_id' => $detail->product_id,
        'imei' => '111111111111111',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
    ]);

    $this->get(route('a4-invoice.show', $purchase))
        ->assertOk()
        ->assertSee('111111111111111');
});

test('a guest is sent to the panel login before a purchase invoice', function () {
    $purchase = purchaseInvoice();

    auth()->logout();

    $this->get(route('a4-invoice.show', $purchase))
        ->assertRedirect(route('filament.user.auth.login'));
});

function purchaseInvoice(): Purchase
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    test()->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'currency' => 'Tk',
        'invoice_logo_type' => InvoiceLogoType::Name,
    ]);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Traders',
        'address' => 'Station Road',
    ]);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 120,
        'purchase_cost' => 100,
    ]);

    $purchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 500,
        'paid' => 500,
        'due' => 0,
        'is_opening' => false,
    ]);

    PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $product->id,
        'quantity_in_sub_units' => 5,
        'qty_in_text' => '5 Pices',
        'purchase_rate' => 100,
        'net_purchase_rate' => 500,
    ]);

    return $purchase;
}
