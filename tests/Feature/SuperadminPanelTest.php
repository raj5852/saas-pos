<?php

use App\Filament\Superadmin\Resources\Tenants\Pages\ListTenants;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SuperadminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the superadmin login', function () {
    $this->get('/superadmin')
        ->assertRedirect(route('filament.superadmin.auth.login'));
});

test('the superadmin login page defaults to light mode', function () {
    $this->get(route('filament.superadmin.auth.login'))
        ->assertOk()
        ->assertSee('--default-theme-mode: light', false);
});

test('shop users cannot access the superadmin panel', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $this->get('/superadmin')->assertForbidden();
});

test('superadmin users can access the superadmin panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin);

    $this->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('Tenants');
});

test('superadmin users cannot access the shop panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin);

    $this->get('/user')->assertForbidden();
});

test('superadmin seeder creates a platform superadmin', function () {
    $this->seed(SuperadminSeeder::class);

    $superadmin = User::query()->where('email', 'superadmin@admin.com')->first();

    expect($superadmin)->not->toBeNull()
        ->and($superadmin->is_superadmin)->toBeTrue()
        ->and($superadmin->tenant_id)->toBeNull();
});
