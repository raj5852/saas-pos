<?php

use App\Models\Customer;
use App\Models\Scopes\TenantScope;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creating a customer assigns the authenticated tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create(['name' => 'Karim']);

    expect($customer->tenant_id)->toBe($tenant->id);
});

test('creating a supplier assigns the authenticated tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);

    expect($supplier->tenant_id)->toBe($tenant->id);
});

test('updating a customer keeps its tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $customer = new Customer(['name' => 'Karim']);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    $this->actingAs($user);

    $customer->name = 'Karim Updated';
    $customer->tenant_id = $otherTenant->id;
    $customer->save();

    $customer->refresh();

    expect($customer->name)->toBe('Karim Updated')
        ->and($customer->tenant_id)->toBe($tenant->id);
});

test('updating another tenant customer is rejected', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $customer = new Customer(['name' => 'Other']);
    $customer->tenant_id = $otherTenant->id;
    $customer->save();

    $this->actingAs($user);

    $customer->name = 'Changed';

    expect($customer->save())->toBeFalse();
    expect(Customer::withoutGlobalScope(TenantScope::class)->find($customer->id)?->name)->toBe('Other');
});

test('deleting another tenant customer is rejected', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $customer = new Customer(['name' => 'Other']);
    $customer->tenant_id = $otherTenant->id;
    $customer->save();

    $this->actingAs($user);

    expect($customer->delete())->toBeFalse();
    expect(Customer::withoutGlobalScope(TenantScope::class)->find($customer->id))->not->toBeNull();
});
