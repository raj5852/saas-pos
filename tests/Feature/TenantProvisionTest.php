<?php

use App\Enums\InvoiceLogoType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Scopes\TenantScope;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\OrderSmsTemplate;
use Database\Seeders\TenantDefaultsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('tenant defaults seeder creates bootstrap records', function () {
    $tenant = Tenant::query()->create(['name' => 'Shop']);

    (new TenantDefaultsSeeder)->run($tenant->id);

    expect(Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(1)
        ->and(Supplier::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(1)
        ->and(Account::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(1)
        ->and(Unit::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(1);
});

test('provisioning a tenant creates the shop user and settings', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'end_date' => '2027-06-01',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'address' => 'Station Road, Dhaka',
        'phone' => '01700000000',
        'whatsapp_number' => '+880 1316-288272',
        'note' => 'Call after 5',
    ]);

    expect($tenant->name)->toBe('Karim Store')
        ->and($tenant->end_date?->toDateString())->toBe('2027-06-01');

    $user = User::query()->where('email', 'karim@shop.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->tenant_id)->toBe($tenant->id)
        ->and($user->name)->toBe('Karim Store')
        ->and($user->is_superadmin)->toBeFalse()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    $setting = Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();

    expect($setting)->not->toBeNull()
        ->and($setting->company_name)->toBe('Karim Store')
        ->and($setting->email)->toBe('karim@shop.test')
        ->and($setting->address)->toBe('Station Road, Dhaka')
        ->and($setting->phone)->toBe('01700000000')
        ->and($setting->invoice_logo_type)->toBe(InvoiceLogoType::Both)
        ->and($setting->order_sms_template)->toBe(OrderSmsTemplate::defaultTemplate())
        ->and($setting->sms_count)->toBe(0)
        ->and($setting->ai_credit)->toBe(0);

    $userPanel = Filament::getPanel('user');

    expect($user->canAccessPanel($userPanel))->toBeTrue();

    $customers = Customer::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->get();
    $suppliers = Supplier::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->get();
    $accounts = Account::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->get();
    $units = Unit::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->get();

    expect($customers)->toHaveCount(1)
        ->and($customers->first()?->is_default)->toBeTrue()
        ->and($customers->first()?->name)->toBe('Walk-in customer')
        ->and($suppliers)->toHaveCount(1)
        ->and($suppliers->first()?->is_default)->toBeTrue()
        ->and($suppliers->first()?->name)->toBe('Default Supplier')
        ->and($accounts)->toHaveCount(1)
        ->and($accounts->first()?->name)->toBe('Cash Counter')
        ->and($accounts->first()?->is_enabled)->toBeTrue()
        ->and($units)->toHaveCount(1)
        ->and($units->first()?->unit_name)->toBe('Pices')
        ->and($units->first()?->is_default)->toBeTrue();

    $info = $tenant->tenantInfo;

    expect($info?->whatsapp_number)->toBe('+880 1316-288272')
        ->and($info?->note)->toBe('Call after 5')
        ->and($info?->whatsappUrl())->toBe('https://wa.me/8801316288272');
});

test('syncing shop details updates tenant user and settings', function () {
    $tenant = Tenant::provision([
        'name' => 'Old Name',
        'admin_email' => 'old@shop.test',
        'admin_password' => 'old-password',
        'phone' => '01711111111',
        'address' => 'Old address',
    ]);

    $tenant->syncShopDetails([
        'name' => 'New Name',
        'end_date' => '2028-01-01',
        'admin_email' => 'new@shop.test',
        'address' => 'New address',
        'phone' => '01722222222',
        'whatsapp_number' => '8801711111111',
        'note' => 'Updated note',
    ]);

    $tenant->refresh();
    $user = $tenant->shopUser;
    $setting = Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();

    expect($tenant->name)->toBe('New Name')
        ->and($tenant->end_date?->toDateString())->toBe('2028-01-01')
        ->and($user?->email)->toBe('new@shop.test')
        ->and($setting?->company_name)->toBe('New Name')
        ->and($setting?->address)->toBe('New address')
        ->and($setting?->phone)->toBe('01722222222')
        ->and($tenant->tenantInfo?->whatsapp_number)->toBe('8801711111111')
        ->and($tenant->tenantInfo?->note)->toBe('Updated note')
        ->and(Hash::check('old-password', $user->password))->toBeTrue();
});

test('a blank whatsapp number stores no link', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'whatsapp_number' => '   ',
        'note' => '   ',
    ]);

    expect($tenant->tenantInfo?->whatsapp_number)->toBeNull()
        ->and($tenant->tenantInfo?->note)->toBeNull()
        ->and($tenant->tenantInfo?->whatsappUrl())->toBeNull();
});

test('provisioning a tenant stores the sms count on settings', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'sms_count' => 250,
    ]);

    $setting = Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();

    expect($setting?->sms_count)->toBe(250);

    $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'sms_count' => 40,
    ]);

    expect($setting?->fresh()->sms_count)->toBe(40);

    $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
    ]);

    expect($setting?->fresh()->sms_count)->toBe(40);

    expect(fn () => $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'sms_count' => -1,
    ]))->toThrow(InvalidArgumentException::class);

    expect($setting?->fresh()->sms_count)->toBe(40);
});

test('provisioning a tenant stores the ai credit on settings', function () {
    $tenant = Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'ai_credit' => 80,
    ]);

    $setting = Setting::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();

    expect($setting?->ai_credit)->toBe(80);

    $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'ai_credit' => 15,
    ]);

    expect($setting?->fresh()->ai_credit)->toBe(15);

    $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
    ]);

    expect($setting?->fresh()->ai_credit)->toBe(15);

    expect(fn () => $tenant->syncShopDetails([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'ai_credit' => -1,
    ]))->toThrow(InvalidArgumentException::class);

    expect($setting?->fresh()->ai_credit)->toBe(15);
});
