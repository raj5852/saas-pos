<?php

use App\Filament\Pages\PrintBarcode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('print barcode page shows the label designer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $script = $manifest['resources/js/print-barcode.js']['file'];

    $this->get(PrintBarcode::getUrl())
        ->assertSuccessful()
        ->assertSee('Print Barcode')
        ->assertSee('Label design')
        ->assertSee('40 per sheet (a4) (1.799 * 1.003)')
        ->assertSee('--label-width: 1.799in', false)
        ->assertDontSee('size: 50mm 25mm', false)
        ->assertSee('Stickers - 148mm x 105mm (A5)')
        ->assertSee('Barcode height must be a whole number from 16 to 80.')
        ->assertSee('Font size must be a whole number from 8 to 24.')
        ->assertSee('Scan or search by code or name')
        ->assertSee('Live preview')
        ->assertSee('openBarcodePrint()', false)
        ->assertSee('"page_size":"A4"', false)
        ->assertDontSee('window.print()', false)
        ->assertSee($script, false);

    expect(substr_count($this->get(PrintBarcode::getUrl())->getContent(), '>Print<'))->toBe(1);
});

test('a shop can search and add its own product to the barcode sheet', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $other = Tenant::query()->create(['name' => 'Other Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $otherUser = User::factory()->create(['tenant_id' => $other->id]);

    $this->actingAs($otherUser);
    $otherCategory = Category::query()->create(['name' => 'Other', 'tenant_id' => $other->id]);
    $otherUnit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $other->id]);
    $foreign = Product::query()->create([
        'product_name' => 'Other pipe',
        'product_code' => '0000000099',
        'category_id' => $otherCategory->id,
        'unit_id' => $otherUnit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 5,
        'tenant_id' => $other->id,
    ]);

    $this->actingAs($user);
    $category = Category::query()->create(['name' => 'Hardware', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $product = Product::query()->create([
        'product_name' => '2 inc pipe',
        'product_code' => '0000000016',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 30,
        'tenant_id' => $tenant->id,
    ]);

    Livewire::test(PrintBarcode::class)
        ->set('productSearch', 'pipe')
        ->assertSee('2 inc pipe')
        ->assertDontSee('Other pipe')
        ->call('addProduct', $product->id)
        ->assertSet('productSearch', '')
        ->assertSee('0000000016')
        ->assertSee('data-barcode="0000000016"', false)
        ->assertSee('40.00 BDT')
        ->call('addProduct', $product->id)
        ->assertSet('lines.0.quantity', 2)
        ->set('productSearch', '0000000016')
        ->call('addFirstResult')
        ->assertSet('lines.0.quantity', 3)
        ->call('addProduct', $foreign->id)
        ->assertCount('lines', 1)
        ->set('lines.0.quantity', 250)
        ->assertSet('lines.0.quantity', 100)
        ->set('lines.0.quantity', 3)
        ->set('paper', 'sheet-20')
        ->assertSee('"page_size":"8in 10in"', false)
        ->set('paper', 'sticker-50x25')
        ->assertSee('3 pages')
        ->assertSee('50mm x 25mm')
        ->assertSee('--label-width: 50mm', false)
        ->assertSee('--label-height: 25mm', false)
        ->assertSee('"page_size":"50mm 25mm"', false)
        ->assertSee('"page_width":"50mm"', false)
        ->assertSee('"page_height":"25mm"', false)
        ->assertSee('barcode-sticker', false)
        ->set('paper', 'not-a-size')
        ->assertSet('paper', 'sheet-40')
        ->assertSee('"page_size":"A4"', false)
        ->set('showName', false)
        ->set('showPrice', false)
        ->assertSet('showBarcode', true)
        ->call('resetLines')
        ->assertSet('lines', []);
});
