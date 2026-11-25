<?php

use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('lists subunits that belong to a main unit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'pieces']);
    $dozen = Unit::query()->create([
        'unit_name' => 'dozen',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
    ]);
    Unit::query()->create(['unit_name' => 'kg']);

    expect(Unit::subunitOptions($dozen->id))
        ->toHaveKey($pieces->id)
        ->toContain('pieces')
        ->and(Unit::subunitOptions(null))->toBe([])
        ->and(Unit::subunitOptions($pieces->id))->toBe([]);
});
