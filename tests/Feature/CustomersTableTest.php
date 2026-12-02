<?php

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the customer filter above the table shows only that customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $karim = Customer::query()->create(['name' => 'Karim Mia']);
    Customer::query()->create(['name' => 'Rahim Store']);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Customer::query()->create(['name' => 'Hidden Customer']);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(CustomerResource::getUrl('index', [
        'filters' => [
            'customer' => ['value' => $karim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertDontSee('Rahim Store')
        ->assertDontSee('Hidden Customer');
});

test('the customers table lists every customer in the shop when no customer is selected', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Customer::query()->create(['name' => 'Karim Mia']);
    Customer::query()->create(['name' => 'Rahim Store']);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Customer::query()->create(['name' => 'Hidden Customer']);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(CustomerResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertSee('Rahim Store')
        ->assertDontSee('Hidden Customer');
});
