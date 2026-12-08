<?php

use App\Enums\LoginHistoryStatus;
use App\Filament\Pages\LoginHistory;
use App\Models\LoginHistory as LoginHistoryModel;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('login event records browser login history for shop users', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0'])
        ->get('/');

    event(new Login('web', $user, false));

    $entry = LoginHistoryModel::withoutGlobalScopes()->first();

    expect($entry)->not->toBeNull()
        ->and($entry->tenant_id)->toBe($tenant->id)
        ->and($entry->user_id)->toBe($user->id)
        ->and($entry->browser)->toBe('Chrome')
        ->and($entry->device)->toBe('Desktop')
        ->and($entry->status)->toBe(LoginHistoryStatus::Login);
});

test('logout event records logout history for shop users', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1'])
        ->get('/');

    event(new Logout('web', $user));

    $entry = LoginHistoryModel::withoutGlobalScopes()->first();

    expect($entry?->status)->toBe(LoginHistoryStatus::Logout)
        ->and($entry?->browser)->toBe('Safari')
        ->and($entry?->device)->toBe('Mobile');
});

test('duplicate login events in one request only create one row', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/120.0'])
        ->get('/');

    event(new Login('web', $user, false));
    event(new Login('web', $user, false));

    expect(LoginHistoryModel::withoutGlobalScopes()->count())->toBe(1);
});

test('superadmin authentication is not recorded', function () {
    $superadmin = User::factory()->superadmin()->create();

    event(new Login('web', $superadmin, false));

    expect(LoginHistoryModel::withoutGlobalScopes()->count())->toBe(0);
});

test('login history page lists only the current tenant rows', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Shop Admin']);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    LoginHistoryModel::factory()->for($user)->login()->create([
        'browser' => 'Chrome',
        'device' => 'Desktop',
        'created_at' => '2026-12-06 10:00:00',
        'updated_at' => '2026-12-06 10:00:00',
    ]);

    LoginHistoryModel::factory()->for($otherUser)->login()->create([
        'browser' => 'Firefox',
        'device' => 'Mobile',
    ]);

    $this->actingAs($user);

    $this->get(LoginHistory::getUrl())
        ->assertOk()
        ->assertSee('Login history')
        ->assertSee('Setting & Customize')
        ->assertSee('Shop Admin')
        ->assertSee('Chrome')
        ->assertSee('Desktop')
        ->assertSee('Login')
        ->assertDontSee('Firefox');
});

test('login history page hides other tenants via tenant scope', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $hiddenTenant = Tenant::query()->create(['name' => 'Hidden Store']);
    $hiddenUser = User::factory()->create(['tenant_id' => $hiddenTenant->id]);
    LoginHistoryModel::factory()->for($hiddenUser)->create();

    $this->actingAs($user);

    expect(LoginHistoryModel::query()->count())->toBe(0)
        ->and(LoginHistoryModel::withoutGlobalScope(TenantScope::class)->count())->toBe(1);
});
