<?php

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductDamageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('voiding a purchase restores stock accounts wallet and appends supplier ledger reversals', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 200,
    ]);
    $supplier->recordOpeningLedger();

    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
    $nagad = Account::query()->create(['name' => 'Nagad', 'opening_balance' => 1000]);
    $pieces = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $pieces->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 120,
        'purchase_cost' => 100,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    $purchase = Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 5,
            'qty_in_text' => '5 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 500,
        ]],
        payments: [
            ['account_id' => $bkash->id, 'amount' => 250],
            ['account_id' => $nagad->id, 'amount' => 200],
        ],
        walletPaid: 50,
        note: 'Split bill',
    );

    $ledgerCountBefore = SupplierLedger::query()->count();

    $purchase->void();

    expect(Purchase::query()->count())->toBe(0)
        ->and(PurchaseDetail::query()->count())->toBe(0)
        ->and($product->inventory?->fresh()->available_stock)->toBe(0)
        ->and($product->inventory?->fresh()->purchased)->toBe(0)
        ->and($supplier->fresh()->wallet_balance)->toBe('200.00')
        ->and($bkash->fresh()->current_balance)->toBe('1000.00')
        ->and($nagad->fresh()->current_balance)->toBe('1000.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(0)
        ->and(SupplierLedger::query()->count())->toBe($ledgerCountBefore + 4)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Purchase)->where('debit', '>', 0)->count())->toBe(1)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Receipt)->count())->toBe(2);
});

test('purchase cannot void when batch stock was damaged', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Store']);
    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
    $pieces = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $pieces->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 120,
        'purchase_cost' => 100,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 5));

    $purchase = Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 5,
            'qty_in_text' => '5 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 500,
        ]],
        payments: [['account_id' => $bkash->id, 'amount' => 500]],
        walletPaid: 0,
        note: null,
    );

    app(ProductDamageRecorder::class)->record($product, [
        'product_id' => $product->id,
        'main_unit_qty' => 1,
        'sub_unit_qty' => null,
        'main_sub_qty' => 1,
        'main_sub_qty_in_text' => '1 Pices',
        'date' => now()->toDateString(),
        'note' => null,
    ]);

    expect($purchase->fresh()->canVoid())->toBeFalse();

    $purchase->void();
})->throws(InvalidArgumentException::class, 'Cannot delete: purchase stock has been used.');

test('voiding an opening stock purchase returns the supplier ledger balance to zero', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Default Supplier',
        'is_default' => true,
        'wallet_balance' => 0,
    ]);
    $supplier->recordOpeningLedger();

    $pieces = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $pieces->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 15,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(1, 0));

    $purchase = $product->recordOpeningStockPurchase(1, 0);

    expect($purchase)->not->toBeNull()
        ->and($supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe('0.00');

    $purchase->void();

    $supplier->refresh();

    expect(Purchase::query()->count())->toBe(0)
        ->and($supplier->wallet_balance)->toBe('0.00')
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Receipt)->count())->toBe(1)
        ->and((float) $supplier->ledgers()->where('type', SupplierLedgerType::Receipt)->value('credit'))->toBe(15.0)
        ->and($supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe('0.00')
        ->and(Transition::query()->count())->toBe(0);
});

test('deleting a purchase after a cash refund returns the account to its opening balance', function () {
    [$purchase, $supplier, $account, $product] = voidablePurchase($this, cash: 1000, walletBalance: 0, walletPaid: 0);

    $purchase->revise([[
        'purchase_detail_id' => $purchase->details()->firstOrFail()->id,
        'product_id' => $product->id,
        'qty_main' => 6,
        'qty_sub' => 0,
        'rate' => 100,
    ]], [], $account->id);

    $purchase->void();

    expect(Purchase::query()->count())->toBe(0)
        ->and($account->fresh()->current_balance)->toBe('5000.00')
        ->and($supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe('0.00');
});

test('deleting a purchase does not restore advance that the edit already returned', function () {
    [$purchase, $supplier, $account, $product] = voidablePurchase($this, cash: 800, walletBalance: 200, walletPaid: 200);

    $purchase->revise([[
        'purchase_detail_id' => $purchase->details()->firstOrFail()->id,
        'product_id' => $product->id,
        'qty_main' => 10,
        'qty_sub' => 0,
        'rate' => 70,
    ]], [], $account->id);

    expect($supplier->fresh()->wallet_balance)->toBe('200.00');

    $purchase->void();

    expect($supplier->fresh()->wallet_balance)->toBe('200.00')
        ->and($account->fresh()->current_balance)->toBe('5000.00')
        ->and($supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe('0.00');
});

/**
 * @return array{0: Purchase, 1: Supplier, 2: Account, 3: Product}
 */
function voidablePurchase(object $test, float $cash, float $walletBalance, float $walletPaid): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'is_default' => false,
        'wallet_balance' => $walletBalance,
    ]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 5000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 120,
        'purchase_cost' => 100,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    $purchase = Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 10,
            'qty_in_text' => '10 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 1000,
        ]],
        payments: [['account_id' => $account->id, 'amount' => $cash]],
        walletPaid: $walletPaid,
        note: null,
    );

    return [$purchase, $supplier, $account, $product];
}
