<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the unit seeder marks Pices as the default unit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);

    (new UnitSeeder)->run($tenant->id);

    $pieces = Unit::query()->where('unit_name', 'Pices')->first();

    expect($pieces)->not->toBeNull()
        ->and($pieces->is_default)->toBeTrue()
        ->and(Unit::query()->where('is_default', true)->count())->toBe(1);
});

test('the default unit cannot be deleted', function () {
    $unit = unitForDeleteTest($this, ['unit_name' => 'Pices', 'is_default' => true]);

    expect($unit->deleteRefusal())->toBe('Cannot delete: the default unit cannot be deleted.')
        ->and(Unit::query()->whereKey($unit->id)->exists())->toBeTrue();
});

test('a unit used as the main unit on a product cannot be deleted', function () {
    $unit = unitForDeleteTest($this, ['unit_name' => 'Box']);

    $category = Category::query()->create(['name' => 'Grocery']);

    Product::query()->create([
        'product_name' => 'Item',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Box',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    expect($unit->deleteRefusal())->toBe('Cannot delete: this unit is used on a product.')
        ->and(Unit::query()->whereKey($unit->id)->exists())->toBeTrue();
});

test('a unit used as the sub unit on a product cannot be deleted', function () {
    $main = unitForDeleteTest($this, ['unit_name' => 'Dozon']);
    $pieces = Unit::query()->create(['unit_name' => 'Pices']);

    $category = Category::query()->create(['name' => 'Grocery']);

    Product::query()->create([
        'product_name' => 'Item',
        'category_id' => $category->id,
        'unit_id' => $main->id,
        'sub_unit' => $pieces->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    expect($pieces->deleteRefusal())->toBe('Cannot delete: this unit is used on a product.')
        ->and(Unit::query()->whereKey($pieces->id)->exists())->toBeTrue();
});

test('an unused non-default unit can be deleted', function () {
    $unit = unitForDeleteTest($this, ['unit_name' => 'Packet']);

    expect($unit->deleteRefusal())->toBeNull();

    $unit->delete();

    expect(Unit::query()->whereKey($unit->id)->exists())->toBeFalse();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function unitForDeleteTest(object $test, array $attributes = []): Unit
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    return Unit::query()->create(array_merge([
        'unit_name' => 'Unit',
        'is_default' => false,
        'tenant_id' => $tenant->id,
    ], $attributes));
}
