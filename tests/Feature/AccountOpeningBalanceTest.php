<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\User;

test('creating an account sets current balance from opening balance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $account = Account::query()->create([
        'name' => 'Cash',
        'opening_balance' => 1500.50,
    ]);

    $openingTransition = Transition::query()->first();

    expect($account->opening_balance)->toBe('1500.50')
        ->and($account->current_balance)->toBe('1500.50')
        ->and($account->uuid)->not->toBeEmpty()
        ->and($openingTransition?->type)->toBe(TransitionType::OpeningBalance)
        ->and($openingTransition?->amount)->toBe('1500.50');
});
