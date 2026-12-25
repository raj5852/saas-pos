<?php

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a shop below the product limit can open create and save a product', function () {
    [$owner, $category] = shopOwnerForProductLimitTest();
    fillShopProductsForLimitTest($owner, $category, Product::MAX_PER_TENANT - 1);

    $this->actingAs($owner);

    $this->get(ProductResource::getUrl('create'))
        ->assertOk();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'product_name' => 'Last allowed item',
            'product_code' => '1999999999',
            'category_id' => $category->id,
            'sale_price' => 20,
            'purchase_cost' => 10,
            'unit_id' => Unit::query()->where('is_default', true)->value('id'),
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Product::query()->count())->toBe(Product::MAX_PER_TENANT)
        ->and(Product::query()->where('product_name', 'Last allowed item')->exists())->toBeTrue();
});

test('a shop at the product limit cannot open the create page', function () {
    [$owner, $category] = shopOwnerForProductLimitTest();
    fillShopProductsForLimitTest($owner, $category, Product::MAX_PER_TENANT);

    $this->actingAs($owner);

    $this->get(ProductResource::getUrl('create'))
        ->assertRedirect(ProductResource::getUrl('index'));

    expect(Product::query()->count())->toBe(Product::MAX_PER_TENANT);
});

test('saving a product is refused when the shop reaches the limit after the form opens', function () {
    [$owner, $category] = shopOwnerForProductLimitTest();
    fillShopProductsForLimitTest($owner, $category, Product::MAX_PER_TENANT - 1);

    $this->actingAs($owner);

    $page = Livewire::test(CreateProduct::class)
        ->fillForm([
            'product_name' => 'Over the limit',
            'product_code' => '1999999998',
            'category_id' => $category->id,
            'sale_price' => 20,
            'purchase_cost' => 10,
            'unit_id' => Unit::query()->where('is_default', true)->value('id'),
        ]);

    Product::query()->create([
        'product_name' => 'Limit filler',
        'product_code' => '1999999997',
        'category_id' => $category->id,
        'unit_id' => Unit::query()->where('is_default', true)->value('id'),
        'sale_price' => 10,
        'purchase_cost' => 5,
    ]);

    $page->call('create')
        ->assertNotified(__('Cannot create: this shop already has 5,000 products.'));

    expect(Product::query()->count())->toBe(Product::MAX_PER_TENANT)
        ->and(Product::query()->where('product_name', 'Over the limit')->exists())->toBeFalse();
});

test('another shop at the product limit does not block this shop', function () {
    [$owner, $category] = shopOwnerForProductLimitTest();

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $otherCategory = Category::query()->create(['name' => 'Other grocery']);
    $otherUnit = Unit::query()->create([
        'unit_name' => 'Pices',
        'is_default' => true,
    ]);

    fillShopProductsForLimitTest(
        $otherUser,
        $otherCategory,
        Product::MAX_PER_TENANT,
        $otherUnit,
        $otherTenant,
    );

    $this->actingAs($owner);

    $this->get(ProductResource::getUrl('create'))
        ->assertOk();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'product_name' => 'Own shop item',
            'product_code' => '1888888888',
            'category_id' => $category->id,
            'sale_price' => 20,
            'purchase_cost' => 10,
            'unit_id' => Unit::query()->where('is_default', true)->value('id'),
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Product::query()->where('product_name', 'Own shop item')->exists())->toBeTrue();
});

/**
 * @return array{0: User, 1: Category}
 */
function shopOwnerForProductLimitTest(): array
{
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
    ]);

    $owner = User::query()->where('email', 'karim@shop.test')->firstOrFail();

    test()->actingAs($owner);

    return [$owner, Category::query()->create(['name' => 'Grocery'])];
}

function fillShopProductsForLimitTest(
    User $user,
    Category $category,
    int $count,
    ?Unit $unit = null,
    ?Tenant $tenant = null,
): void {
    $unit ??= Unit::query()->where('is_default', true)->firstOrFail();
    $tenantId = $tenant?->id ?? $user->tenant_id;
    $now = now();
    $rows = [];

    for ($i = 1; $i <= $count; $i++) {
        $rows[] = [
            'tenant_id' => $tenantId,
            'product_name' => 'Item '.$i,
            'product_code' => str_pad((string) $i, 10, '0', STR_PAD_LEFT),
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'sale_price' => 10,
            'purchase_cost' => 5,
            'has_variant' => 0,
            'has_imei' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (count($rows) === 500) {
            Product::query()->insert($rows);
            $rows = [];
        }
    }

    if ($rows !== []) {
        Product::query()->insert($rows);
    }
}
