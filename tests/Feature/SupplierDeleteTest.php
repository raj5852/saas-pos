<?php

use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a supplier with no ledger rows can be deleted', function () {
    $supplier = supplierForDeleteTest($this);

    expect($supplier->deleteRefusal())->toBeNull();

    $supplier->delete();

    expect(Supplier::query()->count())->toBe(0);
});

test('the default supplier cannot be deleted', function () {
    $supplier = supplierForDeleteTest($this, ['is_default' => true, 'name' => 'Default Supplier']);

    expect($supplier->deleteRefusal())->toBe('Cannot delete: the default supplier cannot be deleted.')
        ->and(Supplier::query()->whereKey($supplier->id)->exists())->toBeTrue();
});

test('a supplier with a ledger row cannot be deleted', function () {
    $supplier = supplierForDeleteTest($this, ['wallet_balance' => 100]);
    $supplier->recordOpeningLedger();

    expect($supplier->deleteRefusal())->toBe('Cannot delete: this supplier has a money record.')
        ->and(Supplier::query()->whereKey($supplier->id)->exists())->toBeTrue();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function supplierForDeleteTest(object $test, array $attributes = []): Supplier
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    return Supplier::query()->create(array_merge([
        'name' => 'Karim Traders',
        'wallet_balance' => 0,
        ...$attributes,
    ]));
}
