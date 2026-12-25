<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

test('a shop login over the configured session limit removes the oldest active session', function () {
    useDatabaseSessions();
    config(['session.max_concurrent' => 2]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    insertShopSession('oldest-session', $user, now()->subMinutes(10)->getTimestamp());
    insertShopSession('newer-session', $user, now()->subMinutes(2)->getTimestamp());

    $this->get('/');

    event(new Login('web', $user, false));

    expect(DB::table('sessions')->where('id', 'oldest-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'newer-session')->exists())->toBeTrue();
});

test('a second shop login keeps the existing session', function () {
    useDatabaseSessions();
    config(['session.max_concurrent' => 2]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    insertShopSession('first-session', $user, now()->subMinutes(5)->getTimestamp());

    $this->get('/');

    event(new Login('web', $user, false));

    expect(DB::table('sessions')->where('id', 'first-session')->exists())->toBeTrue();
});

test('an expired shop session does not count toward the device limit', function () {
    useDatabaseSessions();
    config(['session.max_concurrent' => 2]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    insertShopSession('expired-session', $user, now()->subMinutes((int) config('session.lifetime') + 5)->getTimestamp());
    insertShopSession('active-session', $user, now()->subMinute()->getTimestamp());

    $this->get('/');

    event(new Login('web', $user, false));

    expect(DB::table('sessions')->where('id', 'expired-session')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'active-session')->exists())->toBeTrue();
});

test('a staff login over the shop session limit removes the oldest shop session', function () {
    useDatabaseSessions();
    config(['session.max_concurrent' => 2]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $owner = User::factory()->create(['tenant_id' => $tenant->id]);
    $staff = User::factory()->staff()->create(['tenant_id' => $tenant->id]);

    insertShopSession('owner-session', $owner, now()->subMinutes(12)->getTimestamp());
    insertShopSession('staff-session', $staff, now()->subMinutes(2)->getTimestamp());

    $this->get('/');

    event(new Login('web', $owner, false));

    expect(DB::table('sessions')->where('id', 'owner-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'staff-session')->exists())->toBeTrue();
});

test('another shop sessions stay when this shop logs in over the session limit', function () {
    useDatabaseSessions();
    config(['session.max_concurrent' => 2]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    insertShopSession('oldest-session', $user, now()->subMinutes(10)->getTimestamp());
    insertShopSession('newer-session', $user, now()->subMinutes(2)->getTimestamp());
    insertShopSession('other-shop-session', $otherUser, now()->subMinutes(12)->getTimestamp());

    $this->get('/');

    event(new Login('web', $user, false));

    expect(DB::table('sessions')->where('id', 'other-shop-session')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'oldest-session')->exists())->toBeFalse();
});

test('the default session limit keeps a third shop login', function () {
    useDatabaseSessions();

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    insertShopSession('oldest-session', $user, now()->subMinutes(10)->getTimestamp());
    insertShopSession('newer-session', $user, now()->subMinutes(2)->getTimestamp());

    $this->get('/');

    event(new Login('web', $user, false));

    expect(config('session.max_concurrent'))->toBe(20)
        ->and(DB::table('sessions')->where('id', 'oldest-session')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'newer-session')->exists())->toBeTrue();
});

test('superadmin login does not remove other superadmin sessions', function () {
    useDatabaseSessions();

    $superadmin = User::factory()->superadmin()->create();

    insertShopSession('superadmin-one', $superadmin, now()->subMinutes(10)->getTimestamp());
    insertShopSession('superadmin-two', $superadmin, now()->subMinutes(2)->getTimestamp());

    $this->get('/');

    event(new Login('web', $superadmin, false));

    expect(DB::table('sessions')->where('id', 'superadmin-one')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'superadmin-two')->exists())->toBeTrue();
});

test('impersonating a shop user does not remove that user sessions', function () {
    useDatabaseSessions();

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $shopUser = User::factory()->create(['tenant_id' => $tenant->id]);
    $superadmin = User::factory()->superadmin()->create();

    insertShopSession('shop-one', $shopUser, now()->subMinutes(10)->getTimestamp());
    insertShopSession('shop-two', $shopUser, now()->subMinutes(2)->getTimestamp());

    $this->actingAs($superadmin);
    $superadmin->impersonateShopUser($shopUser);

    expect(DB::table('sessions')->where('id', 'shop-one')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'shop-two')->exists())->toBeTrue()
        ->and(Auth::id())->toBe($shopUser->id);
});

function useDatabaseSessions(): void
{
    config(['session.driver' => 'database']);
    Session::forgetDrivers();
}

function insertShopSession(string $id, User $user, int $lastActivity): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PHPUnit',
        'payload' => '',
        'last_activity' => $lastActivity,
    ]);
}
