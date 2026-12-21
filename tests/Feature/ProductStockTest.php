<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\ProductStock;
use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the stock page lists products with filters above the table', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $snacks = Category::query()->create(['name' => 'Snacks']);
    $acme = Brand::query()->create(['name' => 'Acme']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $rice = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $rice->inventory()->create($rice->openingInventoryAttributes(5, 0));

    Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Oil',
        'category_id' => $snacks->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductStock::getUrl())
        ->assertOk()
        ->assertSee('Stock')
        ->assertSee('Select a product')
        ->assertSee('Product code')
        ->assertSee('Product name')
        ->assertSee('Select category')
        ->assertSee('Select brand')
        ->assertSee('Export PDF')
        ->assertSee('Image')
        ->assertSee('Rice')
        ->assertSee('Oil');
});

test('stock filters keep the matching product code name category and brand', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery']);
    $snacks = Category::query()->create(['name' => 'Snacks']);
    $acme = Brand::query()->create(['name' => 'Acme']);
    $other = Brand::query()->create(['name' => 'Other']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    $rice = Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $grocery->id,
        'brand_id' => $acme->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $oil = Product::query()->create([
        'product_code' => 'OIL-99',
        'product_name' => 'Cooking Oil',
        'category_id' => $snacks->id,
        'brand_id' => $other->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product' => ['value' => (string) $rice->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product_code' => ['value' => 'RICE-001'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'product_name' => ['value' => 'Cooking'],
        ],
    ]))
        ->assertOk()
        ->assertSee('Cooking Oil')
        ->assertDontSee('>Rice<', false);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'category' => ['value' => (string) $snacks->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Cooking Oil')
        ->assertDontSee('>Rice<', false);

    $this->get(ProductStock::getUrl().'?'.http_build_query([
        'filters' => [
            'brand' => ['value' => (string) $acme->id],
        ],
    ]))
        ->assertOk()
        ->assertSee('Rice')
        ->assertDontSee('Cooking Oil');
});

test('the stock page hides view imei for products without imei', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductStock::getUrl())
        ->assertOk()
        ->assertSee('View IMEI')
        ->assertDontSee('wire:click="mountTableAction(\'viewImei\', \''.$rice->getKey().'\'', false);

    Livewire::test(ProductStock::class)
        ->assertActionHidden(TestAction::make('viewImei')->table($rice))
        ->assertActionVisible(TestAction::make('viewImei')->table(
            Product::query()->where('product_name', 'Samsung A05')->firstOrFail(),
        ));
});

test('view imei on the stock page lists only unsold imeis for that product', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Phone Supplier']);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 50000]);
    $category = Category::query()->create(['name' => 'Phones']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $phone = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $phone->inventory()->create($phone->openingInventoryAttributes(0, 0));

    $purchase = Purchase::query()->create([
        'date' => '2026-12-20',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 30000,
        'paid' => 30000,
        'due' => 0,
        'is_opening' => false,
    ]);
    $detail = PurchaseDetail::query()->create([
        'purchase_id' => $purchase->id,
        'product_id' => $phone->id,
        'quantity_in_sub_units' => 3,
        'qty_in_text' => '3 Pices',
        'purchase_rate' => 10000,
        'net_purchase_rate' => 30000,
    ]);
    ProductImei::query()->create([
        'product_id' => $phone->id,
        'imei' => '111111111111111',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
    ]);
    ProductImei::query()->create([
        'product_id' => $phone->id,
        'imei' => '222222222222222',
        'purchase_id' => $purchase->id,
        'purchase_detail_id' => $detail->id,
        'is_sold' => true,
    ]);
    config(['app.env' => 'local']);

    expect(
        ProductImei::query()
            ->where('product_id', $phone->id)
            ->unsold()
            ->orderBy('imei')
            ->pluck('imei')
            ->all(),
    )->toBe(['111111111111111']);

    Livewire::test(ProductStock::class)
        ->mountTableAction('viewImei', $phone)
        ->assertActionMounted(TestAction::make('viewImei')->table($phone));

    $modal = view('filament.resources.products.product-unsold-imeis-modal', [
        'imeis' => ['111111111111111'],
    ])->render();

    expect($modal)->toContain('111111111111111')
        ->and($modal)->not->toContain('222222222222222');
});

test('stock export uses the products on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    foreach (range(1, 12) as $index) {
        $product = Product::query()->create([
            'product_code' => sprintf('P-%02d', $index),
            'product_name' => sprintf('Product %02d', $index),
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'main_unit_name' => 'Pices',
            'sale_price' => 10,
            'purchase_cost' => 5,
        ]);

        $product->forceFill([
            'created_at' => sprintf('2026-01-%02d 00:00:00', $index),
        ])->save();
    }

    $firstPage = Livewire::test(ProductStock::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('product_name')->all())->toBe([
            'Product 01',
            'Product 02',
            'Product 03',
            'Product 04',
            'Product 05',
            'Product 06',
            'Product 07',
            'Product 08',
            'Product 09',
            'Product 10',
        ]);

    $secondPage = Livewire::test(ProductStock::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('product_name')->all())->toBe([
            'Product 11',
            'Product 12',
        ]);

    $download = Livewire::test(ProductStock::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'stock',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toContain('Product 11')
        ->and($csv)->toContain('Product 12')
        ->and($csv)->not->toContain('Product 10')
        ->and($csv)->not->toContain('Image');
});
