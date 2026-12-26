<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\Sales;
use App\Models\Category;
use App\Models\Customer;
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
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('sales lists the shop orders and hides other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $oil = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $dueOrder = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 12,
        'discount' => 20,
        'is_flat_discount' => true,
        'discount_amount' => 20,
        'receivable' => 180,
        'paid' => 150,
        'product_returned' => 5,
        'due' => 30,
        'purchase_cost' => 100,
        'profit' => 80,
        'is_paid' => false,
    ]);

    foreach ([$rice, $oil] as $product) {
        OrderDetail::query()->create([
            'order_id' => $dueOrder->id,
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 20,
            'net_amount' => 20,
        ]);
    }

    $paidOrder = Order::query()->create([
        'date' => '2026-11-28',
        'customer_id' => $customer->id,
        'invoice_no' => 8,
        'discount_amount' => 0,
        'receivable' => 40,
        'paid' => 40,
        'product_returned' => 0,
        'due' => 0,
        'purchase_cost' => 25,
        'profit' => 15,
        'is_paid' => true,
    ]);

    OrderDetail::query()->create([
        'order_id' => $paidOrder->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 40,
        'net_amount' => 40,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $hiddenCustomer = Customer::query()->create(['name' => 'Hidden Customer']);

    Order::query()->create([
        'date' => '2026-11-27',
        'customer_id' => $hiddenCustomer->id,
        'invoice_no' => 99,
        'receivable' => 80,
        'paid' => 80,
        'due' => 0,
        'purchase_cost' => 50,
        'profit' => 30,
        'is_paid' => true,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertSee('Sales')
        ->assertSee('Invoice No.')
        ->assertSee('Customer')
        ->assertSee('Items')
        ->assertSee('Date')
        ->assertSee('Discount')
        ->assertSee('Receivable')
        ->assertSee('Paid')
        ->assertSee('Product Returned')
        ->assertSee('Due')
        ->assertSee('Purchase Cost')
        ->assertSee('Profit')
        ->assertSee('Status')
        ->assertSee('Sold Today')
        ->assertSee('Today Received')
        ->assertSee('Today Profit')
        ->assertSee('Total Sold')
        ->assertSee('Bill No')
        ->assertSee('Start date')
        ->assertSee('End date')
        ->assertSee('Select customer')
        ->assertSee('Select product')
        ->assertSee('Export PDF')
        ->assertSee('Karim Mia')
        ->assertSee('filters%5Binvoice_no%5D%5Binvoice_no%5D=12', false)
        ->assertSee('filters%5Binvoice_no%5D%5Binvoice_no%5D=8', false)
        ->assertSee('filters%5Bcustomer%5D%5Bvalue%5D='.$customer->uuid, false)
        ->assertSee('Nov 29, 2026')
        ->assertSeeInOrder(['Rice * 1 Pices', 'Oil * 1 Pices'], false)
        ->assertSee('12')
        ->assertSee('20.00')
        ->assertSee('180.00')
        ->assertSee('150.00')
        ->assertSee('5.00')
        ->assertSee('30.00')
        ->assertSee('100.00')
        ->assertSee('80.00')
        ->assertSee('8')
        ->assertSee('40.00')
        ->assertSee('25.00')
        ->assertSee('15.00')
        ->assertDontSee('Hidden Customer')
        ->assertDontSee('>99<', false);
});

test('sales filters keep the matching bill date customer and product', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $karim = Customer::query()->create(['name' => 'Karim Mia']);
    $rahim = Customer::query()->create(['name' => 'Rahim Store']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);
    $oil = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $older = Order::query()->create([
        'date' => '2026-11-20',
        'customer_id' => $karim->id,
        'invoice_no' => 11,
        'receivable' => 10,
        'paid' => 10,
        'due' => 0,
        'purchase_cost' => 8,
        'profit' => 2,
        'is_paid' => true,
    ]);
    OrderDetail::query()->create([
        'order_id' => $older->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 10,
        'net_amount' => 10,
    ]);

    $riceSale = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $karim->id,
        'invoice_no' => 12,
        'receivable' => 10,
        'paid' => 10,
        'due' => 0,
        'purchase_cost' => 8,
        'profit' => 2,
        'is_paid' => true,
    ]);
    OrderDetail::query()->create([
        'order_id' => $riceSale->id,
        'product_id' => $rice->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 10,
        'net_amount' => 10,
    ]);

    $oilSale = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $rahim->id,
        'invoice_no' => 13,
        'receivable' => 20,
        'paid' => 20,
        'due' => 0,
        'purchase_cost' => 15,
        'profit' => 5,
        'is_paid' => true,
    ]);
    OrderDetail::query()->create([
        'order_id' => $oilSale->id,
        'product_id' => $oil->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 20,
        'net_amount' => 20,
    ]);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl().'?'.http_build_query([
        'filters' => [
            'start_date' => ['date' => '2026-11-21'],
            'end_date' => ['date' => '2026-11-29'],
        ],
    ]))
        ->assertOk()
        ->assertDontSee('Nov 20, 2026')
        ->assertSee('Karim Mia')
        ->assertSee('Rahim Store');

    $this->get(Sales::getUrl().'?'.http_build_query([
        'filters' => [
            'invoice_no' => ['invoice_no' => '12'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertDontSee('Rahim Store')
        ->assertDontSee('Nov 20, 2026');

    $this->get(Sales::getUrl().'?'.http_build_query([
        'filters' => [
            'customer' => ['value' => $rahim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertDontSee('Karim Mia');

    $this->get(Sales::getUrl().'?'.http_build_query([
        'filters' => [
            'product' => ['value' => (string) $oil->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertDontSee('Karim Mia');
});

test('the sales summary shows today and the shop total in a row', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => now()->toDateString(),
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'receivable' => 500,
        'paid' => 200,
        'due' => 300,
        'purchase_cost' => 420,
        'profit' => 80,
        'is_paid' => false,
    ]);
    Order::query()->create([
        'date' => '2026-01-01',
        'customer_id' => $customer->id,
        'invoice_no' => 2,
        'receivable' => 100,
        'paid' => 100,
        'due' => 0,
        'purchase_cost' => 70,
        'profit' => 30,
        'is_paid' => true,
    ]);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertSee('md:grid-cols-4', false)
        ->assertSeeInOrder(['Sold Today', 'Today Received', 'Today Profit', 'Total Sold'], false)
        ->assertSee('500.00')
        ->assertSee('200.00')
        ->assertSee('80.00')
        ->assertSee('600.00');
});

test('the sales summary subtracts returns from sold today and total sold', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    Order::query()->create([
        'date' => now()->toDateString(),
        'customer_id' => $customer->id,
        'invoice_no' => 1,
        'receivable' => 180,
        'paid' => 180,
        'product_returned' => 30,
        'due' => 0,
        'purchase_cost' => 100,
        'profit' => 50,
        'is_paid' => true,
    ]);

    expect(Sales::summaryFigures())
        ->sold_today->toBe(150.0)
        ->total_sold->toBe(150.0)
        ->received_today->toBe(180.0)
        ->profit_today->toBe(50.0);
});

test('sales export uses the sales on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);

    foreach (range(1, 12) as $invoiceNo) {
        Order::query()->create([
            'date' => sprintf('2026-01-%02d', $invoiceNo),
            'customer_id' => $customer->id,
            'invoice_no' => $invoiceNo,
            'receivable' => 10,
            'paid' => 10,
            'due' => 0,
            'purchase_cost' => 5,
            'profit' => 5,
            'is_paid' => true,
        ]);
    }

    $firstPage = Livewire::test(Sales::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('invoice_no')->all())->toBe([12, 11, 10, 9, 8, 7, 6, 5, 4, 3]);

    $secondPage = Livewire::test(Sales::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('invoice_no')->all())->toBe([2, 1]);

    $download = Livewire::test(Sales::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'sales',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'filter_columns' => ['invoice_no'],
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toBe("\u{FEFF}\"Invoice No.\"\n2\n1\n");
});

test('sales list hides the imei column and filter when imei is off', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertDontSee('fi-ta-header-cell-imeis.imei')
        ->assertDontSee('tableFiltersForm.imei');
});

test('sales list shows and searches sale imeis', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);
    Setting::current()->update(['has_imei' => true]);

    $customer = Customer::query()->create(['name' => 'Karim Mia']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $phone = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $case = Product::query()->create([
        'product_name' => 'Phone Case',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 200,
        'purchase_cost' => 80,
    ]);
    $phoneSale = Order::query()->create([
        'date' => '2026-11-29',
        'customer_id' => $customer->id,
        'invoice_no' => 21,
        'receivable' => 15000,
        'paid' => 15000,
        'due' => 0,
        'purchase_cost' => 10000,
        'profit' => 5000,
        'is_paid' => true,
    ]);
    $phoneDetail = OrderDetail::query()->create([
        'order_id' => $phoneSale->id,
        'product_id' => $phone->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 15000,
        'net_amount' => 15000,
    ]);
    $caseSale = Order::query()->create([
        'date' => '2026-11-28',
        'customer_id' => $customer->id,
        'invoice_no' => 22,
        'receivable' => 200,
        'paid' => 200,
        'due' => 0,
        'purchase_cost' => 80,
        'profit' => 120,
        'is_paid' => true,
    ]);
    OrderDetail::query()->create([
        'order_id' => $caseSale->id,
        'product_id' => $case->id,
        'main_sub_qty' => 1,
        'qty_in_text' => '1 Pices',
        'price' => 200,
        'net_amount' => 200,
    ]);
    $supplier = Supplier::query()->create(['name' => 'Phone Supplier']);
    $purchase = Purchase::query()->create([
        'date' => '2026-11-20',
        'supplier_id' => $supplier->id,
        'bill_no' => 3,
        'payable' => 10000,
        'paid' => 10000,
        'due' => 0,
        'is_opening' => false,
    ]);
    $purchaseDetail = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $phone->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 10000,
        'net_purchase_rate' => 10000,
    ]);
    ProductImei::query()->create([
        'product_id' => $phone->id,
        'imei' => '111111111111111',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $purchaseDetail->id,
        'is_sold' => true,
        'order_id' => $phoneSale->id,
        'order_detail_id' => $phoneDetail->id,
    ]);

    config(['app.env' => 'local']);

    $this->get(Sales::getUrl())
        ->assertOk()
        ->assertSee('IMEI')
        ->assertSee('fi-ta-header-cell-imeis.imei')
        ->assertSee('tableFiltersForm.imei')
        ->assertSee('111111111111111')
        ->assertSee('Samsung A05')
        ->assertSee('Phone Case');

    $this->get(Sales::getUrl().'?'.http_build_query([
        'search' => '111111111111111',
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Phone Case');

    $this->get(Sales::getUrl().'?'.http_build_query([
        'filters' => [
            'imei' => ['imei' => '111111111111111'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Phone Case');
});

test('a guest is sent to the panel login from sales', function () {
    $this->get(Sales::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
