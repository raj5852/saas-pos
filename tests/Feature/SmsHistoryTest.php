<?php

use App\Filament\Pages\SmsHistory;
use App\Models\Customer;
use App\Models\SmsRecord;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('sms history page lists sent messages newest first', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);
    config(['app.env' => 'local']);

    $karim = Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    $older = SmsRecord::query()->create([
        'customer_id' => $karim->id,
        'body' => 'Older promo message',
        'created_at' => '2026-11-01 10:00:00',
        'updated_at' => '2026-11-01 10:00:00',
    ]);

    $newer = SmsRecord::query()->create([
        'customer_id' => $karim->id,
        'body' => 'Thank you Karim! Bill No: 5',
        'created_at' => '2026-12-06 14:00:00',
        'updated_at' => '2026-12-06 14:00:00',
    ]);

    $this->get(SmsHistory::getUrl())
        ->assertSuccessful()
        ->assertSee('SMS history')
        ->assertSee('Karim Mia')
        ->assertSee('01711111111')
        ->assertSee('Thank you Karim! Bill No: 5')
        ->assertSee('Older promo message');

    expect($older->id)->toBeLessThan($newer->id);

    Livewire::test(SmsHistory::class)
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true);
});

test('sms history customer filter limits rows to that customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $karim = Customer::query()->create([
        'name' => 'Karim Mia',
        'phone' => '01711111111',
    ]);

    $rahim = Customer::query()->create([
        'name' => 'Rahim Store',
        'phone' => '01722222222',
    ]);

    $karimRecord = SmsRecord::query()->create([
        'customer_id' => $karim->id,
        'body' => 'Message for Karim',
    ]);

    $rahimRecord = SmsRecord::query()->create([
        'customer_id' => $rahim->id,
        'body' => 'Message for Rahim',
    ]);

    Livewire::test(SmsHistory::class)
        ->filterTable('customer', $karim->uuid)
        ->assertCanSeeTableRecords([$karimRecord])
        ->assertCanNotSeeTableRecords([$rahimRecord]);
});
