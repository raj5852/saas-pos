<?php

use App\Filament\Superadmin\Resources\Tenants\Pages\CreateTenant;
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

test('the tenants list shows days left until the subscription end', function () {
    $this->travelTo('2026-12-16');

    $superadmin = User::factory()->superadmin()->create();
    $open = Tenant::query()->create(['name' => 'Open Shop', 'end_date' => '2027-02-01']);
    $ended = Tenant::query()->create(['name' => 'Ended Shop', 'end_date' => '2026-12-01']);
    $blank = Tenant::query()->create(['name' => 'Blank Shop']);

    expect($open->availableDays())->toBe(47)
        ->and($ended->availableDays())->toBe(-15)
        ->and($blank->availableDays())->toBeNull();

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('Available day')
        ->assertSee('Open Shop')
        ->assertSee('47')
        ->assertSee('Ended Shop')
        ->assertSee('-15');
});

test('the tenants list links the whatsapp number', function () {
    $superadmin = User::factory()->superadmin()->create();
    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'whatsapp_number' => '8801316288272',
        'note' => 'Call after 5',
    ]);

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('WhatsApp number')
        ->assertSee('Note')
        ->assertSee('8801316288272')
        ->assertSee('Call after 5')
        ->assertSee('https://wa.me/8801316288272', false);
});

test('the tenants list sums sms counts', function () {
    $superadmin = User::factory()->superadmin()->create();

    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'sms_count' => 250,
    ]);
    Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
        'sms_count' => 40,
    ]);

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('SMS count')
        ->assertSee('250')
        ->assertSee('40')
        ->assertSee('Sum')
        ->assertSee('290');
});

test('the tenant create form shows whatsapp number and note', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get(CreateTenant::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('WhatsApp number')
        ->assertSee('Note')
        ->assertSee('SMS count')
        ->assertSee('AI credit');
});

test('the tenants list sums ai credits', function () {
    $superadmin = User::factory()->superadmin()->create();

    Tenant::provision([
        'name' => 'Karim Store',
        'admin_email' => 'karim@shop.test',
        'admin_password' => 'secret-password',
        'ai_credit' => 80,
    ]);
    Tenant::provision([
        'name' => 'Rahim Store',
        'admin_email' => 'rahim@shop.test',
        'admin_password' => 'secret-password',
        'ai_credit' => 15,
    ]);

    $this->actingAs($superadmin)
        ->get(ListTenants::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('AI credit')
        ->assertSee('80')
        ->assertSee('15')
        ->assertSee('Sum')
        ->assertSee('95');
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
