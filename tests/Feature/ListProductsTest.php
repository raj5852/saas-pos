<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the products page lists products and shows export', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    Product::query()->create([
        'product_code' => 'RICE-001',
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    config(['app.env' => 'local']);

    $this->get(ProductResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Export PDF')
        ->assertSee('Image')
        ->assertSee('Rice');
});

test('products export uses the products on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);

    foreach (range(1, 12) as $index) {
        Product::query()->create([
            'product_code' => sprintf('P-%02d', $index),
            'product_name' => sprintf('Product %02d', $index),
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'main_unit_name' => 'Pices',
            'sale_price' => 10,
            'purchase_cost' => 5,
        ]);
    }

    $firstPage = Livewire::test(ListProducts::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('product_name')->all())->toBe([
            'Product 12',
            'Product 11',
            'Product 10',
            'Product 09',
            'Product 08',
            'Product 07',
            'Product 06',
            'Product 05',
            'Product 04',
            'Product 03',
        ]);

    $secondPage = Livewire::test(ListProducts::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('product_name')->all())->toBe([
            'Product 02',
            'Product 01',
        ]);

    $download = Livewire::test(ListProducts::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'products',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toContain('Product 02')
        ->and($csv)->toContain('Product 01')
        ->and($csv)->not->toContain('Product 03')
        ->and($csv)->not->toContain('Image');
});
