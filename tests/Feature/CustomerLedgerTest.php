<?php

use App\Enums\CustomerLedgerType;
use App\Filament\Pages\CustomerLedgers;
use App\Filament\Resources\Customers\Tables\CustomerLedgerTable;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the customer seeder writes an opening ledger for each non-zero balance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);

    (new CustomerSeeder)->__invoke(['tenantId' => $tenant->id]);

    $receivable = Customer::query()->where('name', 'Rahim Store')->first();
    $payable = Customer::query()->where('name', 'Karim Traders')->first();
    $default = Customer::query()->where('name', 'Walk-in customer')->first();

    expect($receivable->tenant_id)->toBe($tenant->id)
        ->and($receivable->uuid)->not->toBeEmpty()
        ->and($default->uuid)->not->toBeEmpty()
        ->and($receivable->uuid)->not->toBe($default->uuid)
        ->and($receivable->ledgers)->toHaveCount(1)
        ->and($receivable->ledgers->first()->type)->toBe(CustomerLedgerType::Opening)
        ->and($receivable->ledgers->first()->credit)->toBe('1500.00')
        ->and($receivable->ledgers->first()->balance)->toBe('1500.00')
        ->and($receivable->ledgers->first()->tenant_id)->toBe($tenant->id)
        ->and($payable->ledgers->first()->debit)->toBe('500.00')
        ->and($payable->ledgers->first()->balance)->toBe('-500.00')
        ->and($default->ledgers)->toHaveCount(0);
});

test('creating a customer stores a generated uuid', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
    ]);

    $ledgerUrl = CustomerLedgers::getUrl([
        'filters' => [
            'customer' => ['value' => $customer->uuid],
        ],
    ]);

    expect($customer->uuid)->not->toBeEmpty()
        ->and($customer->fresh()->uuid)->toBe($customer->uuid)
        ->and($ledgerUrl)->toContain('/customer-ledger')
        ->and($ledgerUrl)->toContain($customer->uuid);
});

test('an opening customer due is stored as ledger credit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
        'wallet_balance' => 1000,
    ]);

    $customer->recordOpeningLedger();

    $ledger = $customer->ledgers()->first();

    expect($ledger)->not->toBeNull()
        ->and($ledger->type)->toBe(CustomerLedgerType::Opening)
        ->and($ledger->credit)->toBe('1000.00')
        ->and($ledger->debit)->toBe('0.00')
        ->and($ledger->balance)->toBe('1000.00')
        ->and($customer->ledgers()->count())->toBe(1);
});

test('an opening customer advance is stored as ledger debit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Karim',
        'wallet_balance' => -300,
    ]);

    $customer->recordOpeningLedger();

    $ledger = $customer->ledgers()->first();

    expect($ledger->debit)->toBe('300.00')
        ->and($ledger->credit)->toBe('0.00')
        ->and($ledger->balance)->toBe('-300.00')
        ->and($ledger->balanceLabel())->toBe('অগ্রিম 300.00 BDT')
        ->and($ledger->type)->toBe(CustomerLedgerType::Opening);
});

test('a zero opening customer balance writes no ledger row', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Walk-in customer',
        'wallet_balance' => 0,
    ]);

    $customer->recordOpeningLedger();

    expect($customer->ledgers()->count())->toBe(0);
});

test('a customer receipt lowers a stored due balance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $customer = Customer::query()->create([
        'name' => 'Rahim',
    ]);

    $opening = $customer->ledgers()->create([
        'date' => '2026-11-01',
        'type' => CustomerLedgerType::Opening,
        'debit' => 0,
        'credit' => 1000,
    ]);

    $receipt = $customer->ledgers()->create([
        'date' => '2026-11-05',
        'type' => CustomerLedgerType::Receipt,
        'debit' => 400,
        'credit' => 0,
        'note' => 'Old bill',
    ]);

    $opening->refresh();
    $receipt->refresh();

    expect($opening->particulars())->toBe('Opening balance')
        ->and($opening->balance)->toBe('1000.00')
        ->and($opening->balanceLabel())->toBe('বাকি 1,000.00 BDT')
        ->and($opening->balanceColor())->toBe('danger')
        ->and($opening->debitLabel())->toBe('—')
        ->and($receipt->particulars())->toBe('Received from customer — Old bill')
        ->and($receipt->balance)->toBe('600.00')
        ->and($receipt->balanceLabel())->toBe('বাকি 600.00 BDT')
        ->and($receipt->creditLabel())->toBe('—');
});

test('the customer ledger filter lists thirty customers until a search narrows them', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    foreach (range(1, 31) as $number) {
        Customer::query()->create([
            'name' => 'Customer '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
        ]);
    }

    $defaultOptions = CustomerLedgerTable::customerOptions();
    $searchOptions = CustomerLedgerTable::customerOptions('Customer 31');

    expect($defaultOptions)->toHaveCount(30)
        ->and($defaultOptions)->not->toContain('Customer 31')
        ->and($searchOptions)->toBe([
            Customer::query()->where('name', 'Customer 31')->value('uuid') => 'Customer 31',
        ]);
});
