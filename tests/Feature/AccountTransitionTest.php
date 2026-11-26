<?php

use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('receiving funds creates a received transition and updates owner invested', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $owner = Owner::query()->create(['name' => 'Karim', 'invested' => 0, 'withdrawn' => 0]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 0,
    ]);

    $account->receiveFunds(250.50, 'Capital injection', $owner);

    $account->refresh();
    $owner->refresh();

    $transition = Transition::query()->where('type', TransitionType::Received)->first();

    expect($account->current_balance)->toBe('250.50')
        ->and($owner->invested)->toBe('250.50')
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(1)
        ->and($transition?->transitionable?->is($owner))->toBeTrue();
});

test('withdrawing funds creates a spent transition and updates owner withdrawn', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $owner = Owner::query()->create(['name' => 'Karim', 'invested' => 0, 'withdrawn' => 0]);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $account->withdrawFunds(300, 'Draw', $owner);

    $account->refresh();
    $owner->refresh();

    $transition = Transition::query()
        ->where('type', TransitionType::Spent)
        ->whereNotNull('transitionable_id')
        ->first();

    expect($account->current_balance)->toBe('700.00')
        ->and($owner->withdrawn)->toBe('300.00')
        ->and($transition?->transitionable?->is($owner))->toBeTrue();
});

test('transferring funds creates spent and received transitions on both accounts', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $source = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1000,
    ]);

    $destination = Account::query()->create([
        'name' => 'Bank',
        'opening_balance' => 0,
    ]);

    $source->transferFundsTo($destination, 400, 'Move to bank');

    $source->refresh();
    $destination->refresh();

    expect($source->current_balance)->toBe('600.00')
        ->and($destination->current_balance)->toBe('400.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->where('account_id', $source->id)->count())->toBe(1)
        ->and(Transition::query()->where('type', TransitionType::Received)->where('account_id', $destination->id)->count())->toBe(1)
        ->and(Transition::query()->whereNotNull('transitionable_id')->count())->toBe(0);
});
