<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\ManagePurchases;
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
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('manage purchases lists the shop bills and hides other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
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

    $purchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $supplier->id,
        'bill_no' => 12,
        'payable' => 500,
        'paid' => 450,
        'due' => 50,
        'is_opening' => false,
    ]);

    foreach ([$rice->id => 300, $oil->id => 200] as $productId => $amount) {
        PurchaseDetail::query()->create([
            'purchase_id' => $purchase->id,
            'product_id' => $productId,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => $amount,
            'net_purchase_rate' => $amount,
        ]);
    }

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $otherSupplier = Supplier::query()->create(['name' => 'Hidden Supplier']);

    Purchase::query()->create([
        'date' => '2026-11-28',
        'supplier_id' => $otherSupplier->id,
        'bill_no' => 99,
        'payable' => 80,
        'paid' => 80,
        'due' => 0,
        'is_opening' => false,
    ]);

    $this->actingAs($user);

    // Filament allows a user without FilamentUser only when the environment is local.
    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertSee('Manage Purchases')
        ->assertSee('Bill No')
        ->assertSee('Supplier')
        ->assertSee('Purchase Date')
        ->assertSee('Items')
        ->assertSee('Payable')
        ->assertSee('Paid')
        ->assertSee('Due')
        ->assertSee('Bill no')
        ->assertSee('Start date')
        ->assertSee('End date')
        ->assertSee('Select supplier')
        ->assertSee('Select product')
        ->assertSee('Rahim Traders')
        ->assertSee('filters%5Bsupplier%5D%5Bvalue%5D='.$supplier->uuid, false)
        ->assertSee('Nov 29, 2026')
        ->assertSeeInOrder(['Rice', 'Oil'], false)
        ->assertSee('12')
        ->assertSee('500.00')
        ->assertSee('450.00')
        ->assertSee('50.00')
        ->assertDontSee('Hidden Supplier')
        ->assertDontSee('>99<', false);
});

test('manage purchases filters keep the matching bill date supplier and product', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $rahim = Supplier::query()->create(['name' => 'Rahim Traders']);
    $karim = Supplier::query()->create(['name' => 'Karim Supplier']);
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

    $older = Purchase::query()->create([
        'date' => '2026-11-20',
        'supplier_id' => $rahim->id,
        'bill_no' => 11,
        'payable' => 100,
        'paid' => 100,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $older->id,
        'product_id' => $rice->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 100,
        'net_purchase_rate' => 100,
    ]);

    $ricePurchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $rahim->id,
        'bill_no' => 12,
        'payable' => 100,
        'paid' => 100,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $ricePurchase->id,
        'product_id' => $rice->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 100,
        'net_purchase_rate' => 100,
    ]);

    $oilPurchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $karim->id,
        'bill_no' => 13,
        'payable' => 200,
        'paid' => 200,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $oilPurchase->id,
        'product_id' => $oil->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 200,
        'net_purchase_rate' => 200,
    ]);

    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'start_date' => ['date' => '2026-11-21'],
            'end_date' => ['date' => '2026-11-29'],
        ],
    ]))
        ->assertOk()
        ->assertDontSee('Nov 20, 2026')
        ->assertSee('Rahim Traders')
        ->assertSee('Karim Supplier');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'bill_no' => ['bill_no' => '12'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rahim Traders')
        ->assertDontSee('Karim Supplier')
        ->assertDontSee('Nov 20, 2026');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'supplier' => ['value' => $karim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Supplier')
        ->assertDontSee('Rahim Traders');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'product' => ['value' => (string) $oil->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Supplier')
        ->assertDontSee('Rahim Traders');
});

test('manage purchases sums payable paid and due for the filtered shop bills', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);

    Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $supplier->id,
        'bill_no' => 12,
        'payable' => 500,
        'paid' => 450,
        'due' => 50,
        'is_opening' => false,
    ]);
    Purchase::query()->create([
        'date' => '2026-11-28',
        'supplier_id' => $supplier->id,
        'bill_no' => 11,
        'payable' => 300,
        'paid' => 100,
        'due' => 200,
        'is_opening' => false,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Purchase::query()->create([
        'date' => '2026-11-28',
        'supplier_id' => Supplier::query()->create(['name' => 'Hidden Supplier'])->id,
        'bill_no' => 99,
        'payable' => 9000,
        'paid' => 9000,
        'due' => 0,
        'is_opening' => false,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertSee('Total Payable')
        ->assertSee('Total Paid')
        ->assertSee('Total Due')
        ->assertSee('800.00')
        ->assertSee('550.00')
        ->assertSee('250.00')
        ->assertDontSee('9,000.00')
        ->assertDontSee('9,800.00');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'bill_no' => ['bill_no' => '12'],
        ],
    ]))
        ->assertOk()
        ->assertSee('500.00')
        ->assertSee('450.00')
        ->assertSee('50.00')
        ->assertDontSee('800.00')
        ->assertDontSee('550.00')
        ->assertDontSee('250.00');
});

test('manage purchases list hides the imei column and filter when imei is off', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertDontSee('fi-ta-header-cell-imeis.imei')
        ->assertDontSee('tableFiltersForm.imei');
});

test('manage purchases list shows and searches purchase imeis', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);
    Setting::current()->update(['has_imei' => true]);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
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
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $phonePurchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $supplier->id,
        'bill_no' => 31,
        'payable' => 10000,
        'paid' => 10000,
        'due' => 0,
        'is_opening' => false,
    ]);
    $phoneDetail = PurchaseDetail::query()->create([
        'purchase_id' => $phonePurchase->id,
        'product_id' => $phone->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 10000,
        'net_purchase_rate' => 10000,
    ]);
    $ricePurchase = Purchase::query()->create([
        'date' => '2026-11-28',
        'supplier_id' => $supplier->id,
        'bill_no' => 32,
        'payable' => 10,
        'paid' => 10,
        'due' => 0,
        'is_opening' => false,
    ]);
    PurchaseDetail::query()->create([
        'purchase_id' => $ricePurchase->id,
        'product_id' => $rice->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 10,
    ]);
    ProductImei::query()->create([
        'product_id' => $phone->id,
        'imei' => '111111111111111',
        'purchase_id' => $phonePurchase->id,
        'purchase_detail_id' => $phoneDetail->id,
    ]);

    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertSee('IMEI')
        ->assertSee('fi-ta-header-cell-imeis.imei')
        ->assertSee('tableFiltersForm.imei')
        ->assertSee('111111111111111')
        ->assertSee('Samsung A05')
        ->assertSee('Rice');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'search' => '111111111111111',
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Rice');

    $this->get(ManagePurchases::getUrl().'?'.http_build_query([
        'filters' => [
            'imei' => ['imei' => '111111111111111'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Samsung A05')
        ->assertDontSee('Rice');
});

test('a guest is sent to the panel login from manage purchases', function () {
    $this->get(ManagePurchases::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});

test('manage purchases export uses the purchases on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);

    foreach (range(1, 12) as $billNo) {
        Purchase::query()->create([
            'date' => sprintf('2026-01-%02d', $billNo),
            'supplier_id' => $supplier->id,
            'bill_no' => $billNo,
            'payable' => 10,
            'paid' => 10,
            'due' => 0,
            'is_opening' => false,
        ]);
    }

    config(['app.env' => 'local']);

    $firstPage = Livewire::test(ManagePurchases::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('bill_no')->all())->toBe([12, 11, 10, 9, 8, 7, 6, 5, 4, 3]);

    $secondPage = Livewire::test(ManagePurchases::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('bill_no')->all())->toBe([2, 1]);

    $download = Livewire::test(ManagePurchases::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'purchases',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'filter_columns' => ['bill_no'],
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toBe("\u{FEFF}\"Bill No\"\n2\n1\n");
});
