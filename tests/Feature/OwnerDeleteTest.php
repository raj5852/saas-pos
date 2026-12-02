<?php

use App\Models\Owner;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an owner with no invested or withdrawn balance can be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $owner = Owner::query()->create([
        'name' => 'Karim',
        'invested' => 0,
        'withdrawn' => 0,
    ]);

    expect($owner->canDelete())->toBeTrue();

    $owner->delete();

    expect(Owner::query()->count())->toBe(0);
});

test('an owner with invested funds cannot be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $owner = Owner::query()->create([
        'name' => 'Karim',
        'invested' => 500,
        'withdrawn' => 0,
    ]);

    expect($owner->canDelete())->toBeFalse();
    expect(Owner::query()->count())->toBe(1);
});

test('an owner with withdrawn funds cannot be deleted', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $owner = Owner::query()->create([
        'name' => 'Karim',
        'invested' => 0,
        'withdrawn' => 200,
    ]);

    expect($owner->canDelete())->toBeFalse();
});
