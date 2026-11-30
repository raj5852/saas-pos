<?php

use App\Filament\Pages\ManagePurchases;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('manage purchases lists the shop bills and hides other shops', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Traders']);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $rice = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);
    $oil = Product::query()->create([
        'product_name' => 'Oil',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);

    $purchase = Purchase::query()->create([
        'date' => '2026-11-29',
        'supplier_id' => $supplier->id,
        'bill_no' => 12,
        'payable' => 500,
        'paid' => 450,
        'due' => 50,
        'is_opening' => false,
    ]);

    foreach ([$rice->id => 300, $oil->id => 200] as $productId => $amount) {
        PurchaseDetail::query()->create([
            'purchase_id' => $purchase->id,
            'product_id' => $productId,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => $amount,
            'net_purchase_rate' => $amount,
        ]);
    }

    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);

    $otherSupplier = Supplier::query()->create(['name' => 'Hidden Supplier']);

    Purchase::query()->create([
        'date' => '2026-11-28',
        'supplier_id' => $otherSupplier->id,
        'bill_no' => 99,
        'payable' => 80,
        'paid' => 80,
        'due' => 0,
        'is_opening' => false,
    ]);

    $this->actingAs($user);

    // Filament allows a user without FilamentUser only when the environment is local.
    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertSee('Manage Purchases')
        ->assertSee('Bill No')
        ->assertSee('Supplier')
        ->assertSee('Purchase Date')
        ->assertSee('Items')
        ->assertSee('Payable')
        ->assertSee('Paid')
        ->assertSee('Due')
        ->assertSee('Rahim Traders')
        ->assertSee('filters%5Bsupplier%5D%5Bvalue%5D='.$supplier->uuid, false)
        ->assertSee('Nov 29, 2026')
        ->assertSeeInOrder(['Rice', 'Oil'], false)
        ->assertSee('12')
        ->assertSee('500.00')
        ->assertSee('450.00')
        ->assertSee('50.00')
        ->assertDontSee('Hidden Supplier')
        ->assertDontSee('>99<', false);
});

test('a guest is sent to the panel login from manage purchases', function () {
    $this->get(ManagePurchases::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
