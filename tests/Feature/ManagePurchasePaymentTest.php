<?php

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\ManagePurchases;
use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a later payment reduces the due and records the cash on the supplier and account', function () {
    [$purchase, $supplier, $bkash] = duePurchase($this, wallet: 0, cash: 0);

    $page = new ManagePurchases;
    $page->openDuePayment($purchase);
    $page->payment_date = '2026-11-20';
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '200']], '', false);

    $purchase->refresh();
    $supplier->refresh();
    $bkash->refresh();

    expect((float) $purchase->paid)->toBe(200.0)
        ->and((float) $purchase->due)->toBe(300.0)
        ->and($supplier->wallet_balance)->toBe('0.00')
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->count())->toBe(1)
        ->and((float) $supplier->ledgers()->where('type', SupplierLedgerType::Payment)->value('debit'))->toBe(200.0)
        ->and((float) $bkash->current_balance)->toBe(800.0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(1)
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->first()->date->toDateString())->toBe('2026-11-20')
        ->and(Transition::query()->where('type', TransitionType::Spent)->first()->date->toDateString())->toBe('2026-11-20')
        ->and($page->showDuePaymentModal)->toBeFalse();
});

test('supplier advance pays part of the due and records the wallet use', function () {
    [$purchase, $supplier, $bkash] = duePurchase($this, wallet: 200, cash: 450);

    expect((float) $purchase->due)->toBe(50.0)
        ->and($supplier->fresh()->wallet_balance)->toBe('200.00');

    $page = new ManagePurchases;
    $page->due_payment_purchase_id = $purchase->id;
    $page->payment_date = now()->toDateString();
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '0']], '50', true);

    $purchase->refresh();
    $supplier->refresh();

    expect((float) $purchase->paid)->toBe(500.0)
        ->and((float) $purchase->due)->toBe(0.0)
        ->and($supplier->wallet_balance)->toBe('150.00')
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->count())->toBe(1)
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Wallet)->count())->toBe(1)
        ->and((float) $supplier->ledgers()->where('type', SupplierLedgerType::Wallet)->value('debit'))->toBe(50.0)
        ->and($supplier->ledgers()->orderByDesc('id')->value('balance'))->toBe($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->value('balance'));
});

test('a due payment above the due is not saved', function () {
    [$purchase, $supplier, $bkash] = duePurchase($this, wallet: 0, cash: 0);

    $page = new ManagePurchases;
    $page->due_payment_purchase_id = $purchase->id;
    $page->payment_date = now()->toDateString();
    $page->submitDuePayment([['account_id' => $bkash->id, 'amount' => '600']], '', false);

    $purchase->refresh();

    expect((float) $purchase->due)->toBe(500.0)
        ->and((float) $purchase->paid)->toBe(0.0)
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->count())->toBe(0);
});

/**
 * @return array{0: Purchase, 1: Supplier, 2: Account}
 */
function duePurchase(object $test, float $wallet, float $cash): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => $wallet,
    ]);
    $supplier->recordOpeningLedger();

    $bkash = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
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
            'quantity_in_sub_units' => 5,
            'qty_in_text' => '5 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 500,
        ]],
        payments: $cash > 0 ? [['account_id' => $bkash->id, 'amount' => $cash]] : [],
        walletPaid: 0,
        note: null,
    );

    return [$purchase, $supplier->fresh(), $bkash->fresh()];
}
