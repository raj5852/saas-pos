<?php

use App\Filament\Actions\CurrentPageFilamentExportHeaderAction;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the suppliers page lists suppliers and shows export', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create(['name' => 'Rahim Store']);
    Supplier::query()->create(['name' => 'Karim Traders']);

    config(['app.env' => 'local']);

    $this->get(SupplierResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Rahim Store')
        ->assertSee('Karim Traders')
        ->assertSee('Export PDF');
});

test('suppliers export uses the suppliers on the current table page', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
    ]);

    foreach (range(1, 12) as $index) {
        $supplier = Supplier::query()->create([
            'name' => sprintf('Supplier %02d', $index),
        ]);

        $supplier->forceFill([
            'created_at' => sprintf('2026-01-%02d 00:00:00', $index),
        ])->save();
    }

    $firstPage = Livewire::test(ListSuppliers::class);
    $firstPageExport = collect($firstPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($firstPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($firstPageExport->getRecords()->pluck('name')->all())->toBe([
            'Supplier 01',
            'Supplier 02',
            'Supplier 03',
            'Supplier 04',
            'Supplier 05',
            'Supplier 06',
            'Supplier 07',
            'Supplier 08',
            'Supplier 09',
            'Supplier 10',
        ]);

    $secondPage = Livewire::test(ListSuppliers::class)
        ->call('gotoPage', 2);
    $secondPageExport = collect($secondPage->instance()->getTable()->getHeaderActions())
        ->first(fn (mixed $action): bool => $action instanceof CurrentPageFilamentExportHeaderAction);

    expect($secondPageExport)->toBeInstanceOf(CurrentPageFilamentExportHeaderAction::class)
        ->and($secondPageExport->getRecords()->pluck('name')->all())->toBe([
            'Supplier 11',
            'Supplier 12',
        ]);

    $download = Livewire::test(ListSuppliers::class)
        ->call('gotoPage', 2)
        ->callAction(TestAction::make('export')->table(), [
            'file_name' => 'suppliers',
            'format' => 'csv',
            'page_orientation' => 'landscape',
            'filter_columns' => ['name'],
            'additional_columns' => [],
        ])
        ->assertFileDownloaded();

    $csv = base64_decode((string) data_get($download->effects, 'download.content'));

    expect($csv)->toContain('Supplier 11')
        ->and($csv)->toContain('Supplier 12')
        ->and($csv)->not->toContain('Supplier 10')
        ->and($csv)->not->toContain('Default Supplier');
});
