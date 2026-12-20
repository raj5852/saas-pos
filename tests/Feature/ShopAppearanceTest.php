<?php

use App\Enums\PanelColor;
use App\Enums\ShopLocale;
use App\Filament\Superadmin\Resources\Tenants\Pages\ListTenants;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Filament\Support\Colors\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('language and panel color are read in one query', function () {
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update([
        'locale' => ShopLocale::Bangla,
        'primary_color' => PanelColor::Blue,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    expect(Setting::locale())->toBe('bn')
        ->and(Setting::currentPanelColor())->toBe(PanelColor::Blue)
        ->and(Setting::currentPrimaryPalette())->toBe(Color::Blue);

    $settingsQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => str_contains($query, 'settings'));

    expect($settingsQueries)->toHaveCount(1);
});

test('the shop header shows language and panel color', function () {
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get('/user')
        ->assertOk()
        ->assertSee(__('Language'), false)
        ->assertSee(__('Panel color'), false)
        ->assertSee('name="locale"', false)
        ->assertSee('name="primary_color"', false)
        ->assertSee(route('shop.appearance'), false);
});

test('the shop header saves the language and reloads that shop only', function () {
    $first = Tenant::query()->create(['name' => 'Karim Store']);
    $second = Tenant::query()->create(['name' => 'Rahim Store']);
    $firstUser = User::factory()->create(['tenant_id' => $first->id]);
    $secondUser = User::factory()->create(['tenant_id' => $second->id]);

    $this->actingAs($firstUser)
        ->from('/user')
        ->post(route('shop.appearance'), ['locale' => ShopLocale::Bangla->value])
        ->assertRedirect('/user');

    $this->actingAs($firstUser);
    expect(Setting::current()->locale)->toBe(ShopLocale::Bangla);

    $this->actingAs($secondUser);
    expect(Setting::current()->locale)->toBe(ShopLocale::English);
});

test('the shop header saves the panel color without changing the language', function () {
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update(['locale' => ShopLocale::Bangla]);

    $this->from('/user')
        ->post(route('shop.appearance'), ['primary_color' => PanelColor::Blue->value])
        ->assertRedirect('/user')
        ->assertSessionHasNoErrors();

    $setting = Setting::current()->fresh();

    expect($setting->primary_color)->toBe(PanelColor::Blue)
        ->and($setting->locale)->toBe(ShopLocale::Bangla);

    $this->get('/user')
        ->assertOk()
        ->assertSee('--primary-500:oklch(0.623 0.214 259.815)', false);
});

test('an unknown panel color is rejected', function () {
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->from('/user')
        ->post(route('shop.appearance'), ['primary_color' => 'nope'])
        ->assertSessionHasErrors('primary_color');

    expect(Setting::current()->primary_color)->toBe(PanelColor::Amber);
});

test('a guest cannot change shop appearance', function () {
    $this->post(route('shop.appearance'), ['locale' => ShopLocale::Bangla->value])
        ->assertRedirect(route('filament.user.auth.login'));
});

test('the superadmin panel does not show shop appearance', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertDontSee(route('shop.appearance'), false);

    $this->post(route('shop.appearance'), ['locale' => ShopLocale::Bangla->value])
        ->assertForbidden();
});
