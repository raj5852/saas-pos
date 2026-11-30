<?php

use App\Enums\InvoiceDesign;
use App\Enums\InvoiceLogoType;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the a4 invoice shows the company from settings and sample lines', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'email' => 'shop@example.com',
        'phone' => '01700000000',
        'address' => 'Dhaka',
        'currency' => 'Tk',
        'invoice_logo_type' => InvoiceLogoType::Name,
    ]);

    $this->get(route('a4-invoice'))
        ->assertOk()
        ->assertSee('Demo Shop')
        ->assertSee('shop@example.com')
        ->assertSee('01700000000')
        ->assertSee('Dhaka')
        ->assertSee('1,850.00 Tk')
        ->assertSee('1042')
        ->assertSee('Miniket rice')
        ->assertSee('Total Due')
        ->assertSee('In Word')
        ->assertSee('Rahim Store')
        ->assertDontSee('<img', false);
});

test('the a4 invoice shows the stored logo when the invoice logo type is logo', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'currency' => 'Tk',
        'logo' => 'settings/logo.webp',
        'invoice_logo_type' => InvoiceLogoType::Logo,
    ]);

    $this->get(route('a4-invoice'))
        ->assertOk()
        ->assertSee('Demo Shop')
        ->assertSee('settings/logo.webp', false);
});

test('the invoice preview uses the pos layout when invoice design is pos printer', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'currency' => 'Tk',
        'invoice_logo_type' => InvoiceLogoType::Name,
        'invoice_design' => InvoiceDesign::PosPrinter,
    ]);

    $this->get(route('a4-invoice'))
        ->assertOk()
        ->assertSee('Purchase Invoice', false)
        ->assertSee('w-[80mm]', false)
        ->assertSee('Demo Shop')
        ->assertSee('Miniket rice')
        ->assertSee('In word')
        ->assertDontSee('min-h-[297mm]', false)
        ->assertDontSee('Client Name');
});

test('the barcode a4 invoice shows the company, the invoice word, and a barcode', function () {
    $tenant = Tenant::query()->create(['name' => 'One']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Setting::current()->update([
        'company_name' => 'Demo Shop',
        'email' => 'shop@example.com',
        'phone' => '01700000000',
        'address' => 'Dhaka',
        'currency' => 'Tk',
        'invoice_logo_type' => InvoiceLogoType::Name,
    ]);

    $this->get(route('a4-invoice-barcode'))
        ->assertOk()
        ->assertSee('INVOICE')
        ->assertSee('Demo Shop')
        ->assertSee('shop@example.com')
        ->assertSee('#001042')
        ->assertSee('1,850.00 Tk')
        ->assertSee('Miniket rice')
        ->assertSee('Total Due')
        ->assertSee('<svg', false)
        ->assertDontSee('<img', false);
});
