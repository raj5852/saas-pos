<?php

use App\Enums\ShopLocale;
use App\Filament\Superadmin\Resources\Tenants\Pages\ListTenants;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the shop login page can be installed as an app', function () {
    $this->get(route('filament.user.auth.login'))
        ->assertOk()
        ->assertSee('rel="manifest"', false)
        ->assertSee('manifest.json', false)
        ->assertSee('content="POS"', false)
        ->assertSee('content="#3b4a75"', false)
        ->assertSee('serviceWorker.register', false)
        ->assertSee('<script data-navigate-once>', false)
        ->assertSee('window.shopInstallApp', false)
        ->assertSee('beforeinstallprompt', false);
});

test('the superadmin login page is not installable', function () {
    $this->get(route('filament.superadmin.auth.login'))
        ->assertOk()
        ->assertDontSee('rel="manifest"', false)
        ->assertDontSee('serviceWorker.register', false)
        ->assertDontSee('window.shopInstallApp', false)
        ->assertDontSee(__('Install app'));
});

test('the offline page says there is no internet connection', function () {
    $page = (string) file_get_contents(public_path('offline.html'));

    expect($page)->toContain('No internet connection');
});

test('the installed app opens the shop panel', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);

    expect($manifest['start_url'])->toBe('/user')
        ->and($manifest['name'])->toBe('POS')
        ->and($manifest['short_name'])->toBe('POS')
        ->and($manifest['display'])->toBe('standalone');
});

test('the shop user menu shows install app after profile', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get('/user')
        ->assertOk()
        ->assertSeeInOrder(['Profile', 'Install app'])
        ->assertSee('id="shop-install-app"', false)
        ->assertSee('window.shopInstallApp()', false)
        ->assertSee('beforeinstallprompt', false);
});

test('the shop user menu shows the Bangla install app label', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update(['locale' => ShopLocale::Bangla]);

    $this->get('/user')
        ->assertOk()
        ->assertSee('অ্যাপ ইনস্টল')
        ->assertSee('প্রোফাইল');
});

test('the superadmin panel does not show install app', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertDontSee('Install app')
        ->assertDontSee('id="shop-install-app"', false)
        ->assertDontSee('window.shopInstallApp', false);
});
