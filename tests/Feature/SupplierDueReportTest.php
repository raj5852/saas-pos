<?php

use App\Filament\Pages\SupplierDueReport;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('supplier due report lists only suppliers with purchase or wallet due', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'wallet_balance' => 0,
        'is_default' => true,
    ]);

    $dueSupplier = Supplier::query()->create([
        'name' => 'Rahim Traders',
        'email' => 'rahim@example.com',
        'phone' => '01822222222',
        'address' => 'Chittagong',
        'wallet_balance' => -150,
    ]);

    Supplier::query()->create([
        'name' => 'Cleared Supplier',
        'wallet_balance' => 100,
    ]);

    Purchase::query()->create([
        'supplier_id' => $dueSupplier->id,
        'bill_no' => 1,
        'date' => now()->toDateString(),
        'payable' => 1000,
        'paid' => 700,
        'due' => 300,
        'is_opening' => false,
    ]);

    $listed = SupplierDueReport::dueSuppliersQuery()->get();

    expect($listed)->toHaveCount(1)
        ->and($listed->first()->name)->toBe('Rahim Traders')
        ->and($listed->first()->purchaseDue())->toBe(300.0)
        ->and($listed->first()->directDue())->toBe(150.0)
        ->and($listed->first()->totalDue())->toBe(450.0);

    config(['app.env' => 'local']);

    $this->get(SupplierDueReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Supplier Due Report')
        ->assertSee('Invoice due')
        ->assertSee('Rahim Traders')
        ->assertSee('01822222222')
        ->assertDontSee('Cleared Supplier')
        ->assertDontSee('Default Supplier');
});
