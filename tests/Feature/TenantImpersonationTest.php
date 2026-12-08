<?php

use App\Filament\Pages\Dashboard;
use App\Models\LoginHistory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('superadmin can impersonate a tenant shop user', function () {
    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);
    $shopUser = $tenant->shopUser;

    $this->actingAs($superadmin);

    $superadmin->impersonateShopUser($shopUser);

    $this->assertAuthenticatedAs($shopUser);
    expect(session(User::IMPERSONATOR_SESSION_KEY))->toBe($superadmin->id)
        ->and($shopUser->canAccessPanel(filament()->getPanel('user')))->toBeTrue();
});

test('shop users cannot impersonate another user', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);
    $otherTenant = Tenant::provision([
        'name' => 'Other Store',
        'admin_email' => 'shop@other.test',
        'admin_password' => 'password',
    ]);

    $shopUser = $tenant->shopUser;
    $otherShopUser = $otherTenant->shopUser;

    $this->actingAs($shopUser);

    expect(fn () => $shopUser->impersonateShopUser($otherShopUser))
        ->toThrow(AuthorizationException::class);
});

test('leaving impersonation restores the superadmin session', function () {
    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);

    $this->actingAs($superadmin);
    $superadmin->impersonateShopUser($tenant->shopUser);

    $restored = User::leaveImpersonation();

    $this->assertAuthenticatedAs($superadmin);
    expect($restored->is($superadmin))->toBeTrue()
        ->and(session()->has(User::IMPERSONATOR_SESSION_KEY))->toBeFalse()
        ->and($superadmin->canAccessPanel(filament()->getPanel('superadmin')))->toBeTrue();
});

test('impersonating a shop does not add login history', function () {
    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);

    $this->actingAs($superadmin);
    $superadmin->impersonateShopUser($tenant->shopUser);

    expect(LoginHistory::withoutGlobalScopes()->count())->toBe(0);

    User::leaveImpersonation();

    expect(LoginHistory::withoutGlobalScopes()->count())->toBe(0);
});

test('impersonated shop user can open the user panel', function () {
    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'shop@karim.test',
        'admin_password' => 'password',
    ]);

    $this->actingAs($superadmin);
    $superadmin->impersonateShopUser($tenant->shopUser);

    $this->get(Dashboard::getUrl(panel: 'user'))
        ->assertOk();

    expect(Dashboard::getUrl(panel: 'user'))->toEndWith('/user');
});
