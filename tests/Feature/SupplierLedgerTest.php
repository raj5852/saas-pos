<?php

use App\Enums\SupplierLedgerType;
use App\Filament\Pages\SupplierLedgers;
use App\Filament\Resources\Suppliers\Tables\SupplierLedgerTable;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the supplier seeder writes an opening ledger for each non-zero balance', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);

    (new SupplierSeeder)->__invoke(['tenantId' => $tenant->id]);

    $payable = Supplier::query()->where('name', 'ABC Distributors')->first();
    $receivable = Supplier::query()->where('name', 'Fresh Farm Supply')->first();
    $default = Supplier::query()->where('name', 'Default Supplier')->first();

    expect($payable->tenant_id)->toBe($tenant->id)
        ->and($payable->uuid)->not->toBeEmpty()
        ->and($default->uuid)->not->toBeEmpty()
        ->and($payable->uuid)->not->toBe($default->uuid)
        ->and($payable->ledgers)->toHaveCount(1)
        ->and($payable->ledgers->first()->type)->toBe(SupplierLedgerType::Opening)
        ->and($payable->ledgers->first()->credit)->toBe('2500.00')
        ->and($payable->ledgers->first()->balance)->toBe('2500.00')
        ->and($payable->ledgers->first()->tenant_id)->toBe($tenant->id)
        ->and($receivable->ledgers->first()->debit)->toBe('300.00')
        ->and($default->ledgers)->toHaveCount(0);
});

test('creating a supplier stores a generated uuid', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
    ]);

    $ledgerUrl = SupplierLedgers::getUrl([
        'filters' => [
            'supplier' => ['value' => $supplier->uuid],
        ],
    ]);

    expect($supplier->uuid)->not->toBeEmpty()
        ->and($supplier->fresh()->uuid)->toBe($supplier->uuid)
        ->and($ledgerUrl)->toContain('/supplier-ledger')
        ->and($ledgerUrl)->toContain($supplier->uuid);
});

test('an opening payable is stored as ledger credit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
        'wallet_balance' => -1000,
    ]);

    $supplier->recordOpeningLedger();

    $ledger = $supplier->ledgers()->first();

    expect($ledger)->not->toBeNull()
        ->and($ledger->type)->toBe(SupplierLedgerType::Opening)
        ->and($ledger->credit)->toBe('1000.00')
        ->and($ledger->debit)->toBe('0.00')
        ->and($supplier->ledgers()->count())->toBe(1);
});

test('an opening receivable is stored as ledger debit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Fresh Farm',
        'wallet_balance' => 300,
    ]);

    $supplier->recordOpeningLedger();

    $ledger = $supplier->ledgers()->first();

    expect($ledger->debit)->toBe('300.00')
        ->and($ledger->credit)->toBe('0.00')
        ->and($ledger->type)->toBe(SupplierLedgerType::Opening);
});

test('a zero opening supplier balance writes no ledger row', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Default Supplier',
        'wallet_balance' => 0,
    ]);

    $supplier->recordOpeningLedger();

    expect($supplier->ledgers()->count())->toBe(0);
});

test('a supplier ledger balance grows with credit and falls with debit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
    ]);

    $opening = $supplier->ledgers()->create([
        'date' => '2026-11-01',
        'type' => SupplierLedgerType::Opening,
        'debit' => 0,
        'credit' => 1000,
    ]);

    $payment = $supplier->ledgers()->create([
        'date' => '2026-11-05',
        'type' => SupplierLedgerType::Payment,
        'debit' => 400,
        'credit' => 0,
        'note' => 'Old bill',
    ]);

    $opening->refresh();
    $payment->refresh();

    expect($opening->particulars())->toBe('Opening balance')
        ->and($opening->balance)->toBe('1000.00')
        ->and($opening->balanceLabel())->toBe('বাকি 1,000.00 BDT')
        ->and($opening->balanceColor())->toBe('danger')
        ->and($opening->debitLabel())->toBe('—')
        ->and($payment->particulars())->toBe('Paid to supplier — Old bill')
        ->and($payment->balance)->toBe('600.00')
        ->and($payment->balanceLabel())->toBe('বাকি 600.00 BDT')
        ->and($payment->creditLabel())->toBe('—');
});

test('a purchase ledger line names the bill number', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
    ]);

    $purchase = Purchase::query()->create([
        'date' => '2026-11-01',
        'supplier_id' => $supplier->id,
        'bill_no' => 35,
        'payable' => 500,
        'paid' => 0,
        'due' => 500,
    ]);

    $ledger = $supplier->ledgers()->create([
        'date' => '2026-11-01',
        'type' => SupplierLedgerType::Purchase,
        'debit' => 0,
        'credit' => 500,
        'ledgerable_type' => $purchase->getMorphClass(),
        'ledgerable_id' => $purchase->id,
    ]);

    $ledger->refresh();

    expect($ledger->particulars())->toBe('Purchase #35');
});

test('a supplier ledger stores a purchase on the credit side', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'ABC Traders',
    ]);

    $ledger = $supplier->ledgers()->create([
        'date' => '2026-11-28',
        'type' => SupplierLedgerType::Purchase,
        'debit' => 0,
        'credit' => 1000,
    ]);

    $ledger->refresh();

    expect($ledger->credit)->toBe('1000.00')
        ->and($ledger->debit)->toBe('0.00')
        ->and($ledger->type)->toBe(SupplierLedgerType::Purchase)
        ->and($ledger->supplier->is($supplier))->toBeTrue()
        ->and(SupplierLedger::query()->count())->toBe(1);
});

test('the supplier ledger filter lists thirty suppliers until a search narrows them', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    foreach (range(1, 31) as $number) {
        Supplier::query()->create([
            'name' => 'Supplier '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
        ]);
    }

    $defaultOptions = SupplierLedgerTable::supplierOptions();
    $searchOptions = SupplierLedgerTable::supplierOptions('Supplier 31');

    expect($defaultOptions)->toHaveCount(30)
        ->and($defaultOptions)->not->toContain('Supplier 31')
        ->and($searchOptions)->toBe([
            Supplier::query()->where('name', 'Supplier 31')->value('uuid') => 'Supplier 31',
        ]);
});
