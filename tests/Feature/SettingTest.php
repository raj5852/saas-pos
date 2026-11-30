<?php

use App\Enums\BarcodeType;
use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        ->and($setting->barcode_type)->toBe(BarcodeType::Single);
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
        ->and($first->barcode_type)->toBe(BarcodeType::Single);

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
