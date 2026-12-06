<?php

use App\Filament\Pages\Settings;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderSmsTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('settings page shows general and order sms tabs with placeholders', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(Settings::getUrl())
        ->assertSuccessful()
        ->assertSee('General')
        ->assertSee('Order SMS')
        ->assertSee('{customer_name}')
        ->assertSee('{bill_no}')
        ->assertSee('Estimated SMS per order')
        ->assertSee('Preview with sample data')
        ->assertSee('Available placeholders');
});

test('settings saves order sms template', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Setting::current()->update(['company_name' => 'Demo Store']);

    $template = 'Hello {customer_name}, bill {bill_no}.';

    Livewire::test(Settings::class)
        ->fillForm([
            'order_sms_template' => $template,
        ])
        ->call('save')
        ->assertNotified();

    expect(Setting::current()->fresh()->order_sms_template)->toBe($template);
});

test('order sms template estimates parts from sample values', function () {
    $template = OrderSmsTemplate::defaultTemplate();

    expect(OrderSmsTemplate::estimatedParts($template))->toBeGreaterThan(0)
        ->and(OrderSmsTemplate::renderSample($template))->toContain('Karim Mia')
        ->and(OrderSmsTemplate::renderSample($template))->toContain('1024');
});
