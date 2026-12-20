<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Pages\ProductStock;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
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
