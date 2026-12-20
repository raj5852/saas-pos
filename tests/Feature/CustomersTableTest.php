<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the customer filter above the table shows only that customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $karim = Customer::query()->create(['name' => 'Karim Mia']);
    Customer::query()->create(['name' => 'Rahim Store']);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Customer::query()->create(['name' => 'Hidden Customer']);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(CustomerResource::getUrl('index', [
        'filters' => [
            'customer' => ['value' => $karim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertDontSee('Rahim Store')
        ->assertDontSee('Hidden Customer');
});

test('the customers table sums total due and leaves out advances the walk-in and other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $karim = Customer::query()->create([
        'name' => 'Karim Mia',
        'wallet_balance' => 200,
    ]);
    Order::query()->create([
        'customer_id' => $karim->id,
        'invoice_no' => 1,
        'date' => now()->toDateString(),
        'receivable' => 1000,
        'paid' => 400,
        'due' => 600,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    $rahim = Customer::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => -50,
    ]);
    Order::query()->create([
        'customer_id' => $rahim->id,
        'invoice_no' => 2,
        'date' => now()->toDateString(),
        'receivable' => 100,
        'paid' => 0,
        'due' => 100,
        'purchase_cost' => 0,
        'profit' => 0,
        'is_paid' => false,
    ]);

    Customer::query()->create([
        'name' => 'Walk-in',
        'is_default' => true,
        'wallet_balance' => 5000,
    ]);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Customer::query()->create([
        'name' => 'Hidden Customer',
        'wallet_balance' => 7000,
    ]);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(CustomerResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertSee('Rahim Store')
        ->assertSee('Total due')
        ->assertSee('900.00')
        ->assertDontSee('Walk-in')
        ->assertDontSee('5,000.00')
        ->assertDontSee('5,900.00')
        ->assertDontSee('Hidden Customer')
        ->assertDontSee('7,000.00');

    $this->get(CustomerResource::getUrl('index', [
        'filters' => [
            'customer' => ['value' => $karim->uuid],
        ],
    ]))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertDontSee('Rahim Store')
        ->assertDontSee('900.00');
});

test('the customers table lists every customer in the shop when no customer is selected', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Customer::query()->create(['name' => 'Karim Mia']);
    Customer::query()->create(['name' => 'Rahim Store']);

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    Customer::query()->create(['name' => 'Hidden Customer']);

    $this->actingAs($user);

    config(['app.env' => 'local']);

    $this->get(CustomerResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Karim Mia')
        ->assertSee('Rahim Store')
        ->assertSee('Export PDF')
        ->assertDontSee('Hidden Customer');
});

test('customers export uses the customers on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Customer::query()->create([
        'name' => 'Walk-in',
        'is_default' => true,
    ]);

    foreach (range(1, 12) as $index) {
        $customer = Customer::query()->create([
            'name' => sprintf('Customer %02d', $index),
        ]);

        $customer->forceFill([
            'created_at' => sprintf('2026-01-%02d 00:00:00', $index),
        ])->save();
    }

    $firstPage = Livewire::test(ListCustomers::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('name')->all())->toBe([
            'Customer 01',
            'Customer 02',
            'Customer 03',
            'Customer 04',
            'Customer 05',
            'Customer 06',
            'Customer 07',
            'Customer 08',
            'Customer 09',
            'Customer 10',
        ]);

    $secondPage = Livewire::test(ListCustomers::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('name')->all())->toBe([
            'Customer 11',
            'Customer 12',
        ]);

    $download = Livewire::test(ListCustomers::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'customers',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'filter_columns' => ['name'],
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toContain('Customer 11')
        ->and($csv)->toContain('Customer 12')
        ->and($csv)->not->toContain('Customer 10')
        ->and($csv)->not->toContain('Walk-in');
});
