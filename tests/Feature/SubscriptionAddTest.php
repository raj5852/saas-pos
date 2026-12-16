<?php

use App\Filament\Superadmin\Pages\SubscriptionAdd;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a blank end date starts the new months from today', function () {
    $this->travelTo('2026-12-16');

    $tenant = Tenant::query()->create(['name' => 'Karim Store']);

    $history = $tenant->addSubscription(2, 200);

    $tenant->refresh();

    expect($tenant->end_date->toDateString())->toBe('2027-02-16')
        ->and($history->months)->toBe(2)
        ->and($history->monthly_cost)->toBe('200.00')
        ->and($history->total)->toBe('400.00')
        ->and($history->previous_end_date)->toBeNull()
        ->and($history->end_date->toDateString())->toBe('2027-02-16')
        ->and(Tenant::subscriptionEndedOn($tenant->id))->toBeNull();
});

test('months are added after a current end date', function () {
    $this->travelTo('2026-12-16');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2027-03-31',
    ]);

    $tenant->addSubscription(2, 200);

    $tenant->refresh();
    $history = $tenant->subscriptionHistories()->first();

    expect($tenant->end_date->toDateString())->toBe('2027-05-31')
        ->and($history?->previous_end_date?->toDateString())->toBe('2027-03-31')
        ->and($history?->end_date->toDateString())->toBe('2027-05-31');
});

test('an ended subscription starts again from today', function () {
    $this->travelTo('2026-12-16');

    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2026-12-01',
    ]);

    $tenant->addSubscription(1, 200);

    $tenant->refresh();
    $history = $tenant->subscriptionHistories()->first();

    expect($tenant->end_date->toDateString())->toBe('2027-01-16')
        ->and($history?->previous_end_date?->toDateString())->toBe('2026-12-01')
        ->and(Tenant::subscriptionEndedOn($tenant->id))->toBeNull();
});

test('a second subscription continues from the new end date', function () {
    $this->travelTo('2026-12-16');

    $tenant = Tenant::query()->create(['name' => 'Karim Store']);

    $tenant->addSubscription(1, 200);
    $tenant->refresh();
    $tenant->addSubscription(1, 200);

    $tenant->refresh();

    expect($tenant->end_date->toDateString())->toBe('2027-02-16')
        ->and($tenant->subscriptionHistories()->count())->toBe(2)
        ->and($tenant->subscriptionHistories()->latest('id')->first()?->previous_end_date?->toDateString())->toBe('2027-01-16');
});

test('a month count outside 1 to 120 is refused', function () {
    $tenant = Tenant::query()->create([
        'name' => 'Karim Store',
        'end_date' => '2027-03-31',
    ]);

    expect(fn () => $tenant->addSubscription(0, 200))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $tenant->addSubscription(2, -1))
        ->toThrow(InvalidArgumentException::class);

    $tenant->refresh();

    expect($tenant->end_date->toDateString())->toBe('2027-03-31')
        ->and(SubscriptionHistory::query()->count())->toBe(0);
});

test('the superadmin subscription page lists the saved history', function () {
    $this->travelTo('2026-12-16');

    $superadmin = User::factory()->superadmin()->create();
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $tenant->addSubscription(2, 200);
    $tenant->refresh();
    $tenant->addSubscription(1, 100);

    $this->actingAs($superadmin)
        ->get(SubscriptionAdd::getUrl(panel: 'superadmin'))
        ->assertOk()
        ->assertSee('Subscription add')
        ->assertSee('Months')
        ->assertSee('Monthly cost')
        ->assertSee('Karim Store')
        ->assertSee('Subscription history')
        ->assertSee('Select a shop')
        ->assertSee('Feb 16, 2027')
        ->assertSee('400.00')
        ->assertSee('Sum')
        ->assertSee('500.00');
});

test('the subscription history shop filter hides other shops', function () {
    $this->travelTo('2026-12-16');

    $superadmin = User::factory()->superadmin()->create();
    $this->actingAs($superadmin);

    $karim = Tenant::query()->create(['name' => 'Karim Store']);
    $rahim = Tenant::query()->create(['name' => 'Rahim Store']);
    $karimHistory = $karim->addSubscription(2, 200);
    $rahimHistory = $rahim->addSubscription(1, 100);

    Livewire::test(SubscriptionAdd::class)
        ->filterTable('tenant', $karim->id)
        ->assertCanSeeTableRecords([$karimHistory])
        ->assertCanNotSeeTableRecords([$rahimHistory])
        ->assertSee('400.00')
        ->assertDontSee('100.00')
        ->assertDontSee('500.00');
});

test('a shop user cannot open subscription add', function () {
    $tenant = Tenant::query()->create(['name' => 'Karim Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user)
        ->get('/superadmin/subscription-add')
        ->assertForbidden();
});

test('a guest is sent to the superadmin login from subscription add', function () {
    $this->get(SubscriptionAdd::getUrl(panel: 'superadmin'))
        ->assertRedirect(route('filament.superadmin.auth.login'));
});
