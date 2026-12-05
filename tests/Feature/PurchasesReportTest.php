<?php

use App\Filament\Pages\PurchasesReport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('purchase report lists purchase lines within the selected date range', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $inRange = Purchase::query()->create([
        'date' => '2026-12-10',
        'supplier_id' => $supplier->id,
        'bill_no' => 5,
        'payable' => 500,
        'paid' => 500,
        'due' => 0,
        'is_opening' => false,
    ]);

    PurchaseDetail::query()->create([
        'purchase_id' => $inRange->id,
        'product_id' => $rice->id,
        'quantity_in_sub_units' => 50,
        'qty_in_text' => '50 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 500,
    ]);

    $outOfRange = Purchase::query()->create([
        'date' => '2026-11-20',
        'supplier_id' => $supplier->id,
        'bill_no' => 1,
        'payable' => 100,
        'paid' => 100,
        'due' => 0,
        'is_opening' => false,
    ]);

    PurchaseDetail::query()->create([
        'purchase_id' => $outOfRange->id,
        'product_id' => $rice->id,
        'quantity_in_sub_units' => 10,
        'qty_in_text' => '10 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 100,
    ]);

    $listed = PurchasesReport::purchaseLinesQuery(
        Carbon::parse('2026-12-01'),
        Carbon::parse('2026-12-31'),
    )->get();

    expect($listed)->toHaveCount(1)
        ->and($listed->first()->purchase->bill_no)->toBe(5)
        ->and($listed->first()->product->product_name)->toBe('Rice')
        ->and($listed->first()->qty_in_text)->toBe('50 Pices')
        ->and((float) $listed->first()->purchase_rate)->toBe(10.0)
        ->and((float) $listed->first()->net_purchase_rate)->toBe(500.0);

    config(['app.env' => 'local']);

    $this->get(PurchasesReport::getUrl())
        ->assertSuccessful()
        ->assertSee('Purchase Report')
        ->assertSee('Purchase no')
        ->assertSee('Unit price')
        ->assertSee('Rice')
        ->assertSee('50 Pices')
        ->assertDontSee('10 Pices');
});

test('purchase report defaults to the current calendar month', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $period = (new PurchasesReport)->resolvedPeriod();

    expect($period)->not->toBeNull()
        ->and($period[0]->toDateString())->toBe('2026-12-01')
        ->and($period[1]->toDateString())->toBe('2026-12-31');
});
