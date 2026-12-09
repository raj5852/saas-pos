<?php

use App\Enums\BarcodeType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Enums\PanelColor;
use App\Filament\Pages\AddPurchase;
use App\Filament\Pages\Pos;
use App\Filament\Pages\Settings;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Filament\Support\Colors\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('setting seeder creates one demo row for the tenant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);

    (new SettingSeeder)->run($tenant->id);

    $setting = Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();

    expect($setting)->not->toBeNull()
        ->and($setting->company_name)->toBe('Demo Store')
        ->and($setting->email)->toBe('shop@demo.test')
        ->and($setting->currency)->toBe('BDT')
        ->and($setting->low_stock_quantity)->toBe(10)
        ->and($setting->invoice_logo_type)->toBe(InvoiceLogoType::Logo)
        ->and($setting->invoice_design)->toBe(InvoiceDesign::A4)
        ->and($setting->barcode_type)->toBe(BarcodeType::Single)
        ->and($setting->primary_color)->toBe(PanelColor::Amber);
});

test('each tenant receives one settings row with the default choices', function () {
    $firstTenant = Tenant::query()->create(['name' => 'One']);
    $secondTenant = Tenant::query()->create(['name' => 'Two']);
    $firstUser = User::factory()->create(['tenant_id' => $firstTenant->id]);
    $secondUser = User::factory()->create(['tenant_id' => $secondTenant->id]);

    $this->actingAs($firstUser);

    $first = Setting::current();
    $again = Setting::current();

    expect($first->is($again))->toBeTrue()
        ->and($first->tenant_id)->toBe($firstTenant->id)
        ->and($first->company_name)->toBeNull()
        ->and($first->currency)->toBe('BDT')
        ->and($first->low_stock_quantity)->toBe(0)
        ->and($first->invoice_logo_type)->toBe(InvoiceLogoType::Logo)
        ->and($first->invoice_design)->toBe(InvoiceDesign::A4)
        ->and($first->barcode_type)->toBe(BarcodeType::Single)
        ->and($first->primary_color)->toBe(PanelColor::Amber);

    $this->actingAs($secondUser);

    $second = Setting::current();

    expect($second->is($first))->toBeFalse()
        ->and($second->tenant_id)->toBe($secondTenant->id)
        ->and(Setting::query()->withoutGlobalScopes()->count())->toBe(2);
});

test('a tenant can store company details on its settings row', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $setting = Setting::current();

    $setting->update([
        'company_name' => 'Demo Shop',
        'email' => 'shop@example.com',
        'phone' => '01700000000',
        'address' => 'Dhaka',
        'currency' => 'BDT',
        'low_stock_quantity' => 5,
    ]);

    $setting->refresh();

    expect($setting->company_name)->toBe('Demo Shop')
        ->and($setting->email)->toBe('shop@example.com')
        ->and($setting->phone)->toBe('01700000000')
        ->and($setting->address)->toBe('Dhaka')
        ->and($setting->low_stock_quantity)->toBe(5);
});

test('a shop panel color stays on that shop', function () {
    $firstTenant = Tenant::query()->create(['name' => 'One']);
    $secondTenant = Tenant::query()->create(['name' => 'Two']);
    $firstUser = User::factory()->create(['tenant_id' => $firstTenant->id]);
    $secondUser = User::factory()->create(['tenant_id' => $secondTenant->id]);

    $this->actingAs($firstUser);

    Setting::current()->update(['primary_color' => PanelColor::Blue]);

    expect(Setting::currentPrimaryPalette())->toBe(Color::Blue);

    $this->actingAs($secondUser);

    expect(Setting::current()->primary_color)->toBe(PanelColor::Amber)
        ->and(Setting::currentPrimaryPalette())->toBe(Color::Amber);
});

test('an unknown panel color falls back to amber', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $setting = Setting::current();

    DB::table('settings')->where('id', $setting->id)->update([
        'primary_color' => 'not-a-color',
    ]);

    expect(Setting::currentPrimaryPalette())->toBe(Color::Amber);
});

test('panel color falls back to amber without a shop user', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update(['primary_color' => PanelColor::Blue]);

    auth()->logout();

    expect(Setting::currentPrimaryPalette())->toBe(Color::Amber);
});

test('the user panel uses the shop primary color', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update(['primary_color' => PanelColor::Blue]);

    $this->get(Settings::getUrl())
        ->assertSuccessful()
        ->assertSee('--primary-500:oklch(0.623 0.214 259.815)', false);
});

test('pos and add purchase use the shop primary color', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update(['primary_color' => PanelColor::Blue]);

    foreach ([Pos::getUrl(), AddPurchase::getUrl()] as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSee('bg-brand', false)
            ->assertSee('--primary-500:oklch(0.623 0.214 259.815)', false)
            ->assertDontSee('#40c4b4', false)
            ->assertDontSee('#e57373', false);
    }
});

test('money uses the shop currency once per request', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    expect(Setting::query()->count())->toBe(0)
        ->and(money(10))->toBe('10.00 BDT')
        ->and(Setting::query()->count())->toBe(0);

    Setting::current()->update(['currency' => 'Tk']);

    expect(money(40))->toBe('40.00 Tk');

    DB::flushQueryLog();
    DB::enableQueryLog();

    expect(money(40))->toBe('40.00 Tk')
        ->and(collect(DB::getQueryLog())->pluck('query')->join(' '))->not->toContain('settings');

    $this->get(Pos::getUrl())
        ->assertSuccessful()
        ->assertSee('Tk')
        ->assertSee('50 takes 50 Tk off');
});

test('the login page keeps the amber primary color', function () {
    $this->get(route('filament.user.auth.login'))
        ->assertSuccessful()
        ->assertSee('--primary-500:oklch(0.769 0.188 70.08)', false)
        ->assertDontSee('--primary-500:oklch(0.623 0.214 259.815)', false);
});
