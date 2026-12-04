<?php

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\ManagePurchases;
use App\Filament\Pages\PurchaseReport;
use App\Models\Account;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a purchase report lists payments and opens the due payment modal', function () {
    [$purchase] = reportedPurchase($this);

    config(['app.env' => 'local']);

    $this->get(ManagePurchases::getUrl())
        ->assertOk()
        ->assertSee('Show report')
        ->assertSee(PurchaseReport::getUrl(['purchase' => $purchase]), false);

    $this->get(PurchaseReport::getUrl(['purchase' => $purchase]))
        ->assertOk()
        ->assertSee('Bill 1')
        ->assertSee('Rahim Store')
        ->assertSee('Purchase Due')
        ->assertSee('150.00')
        ->assertSee('Add payment')
        ->assertSee('id="add-purchase-payment"', false)
        ->assertDontSee('id="add-purchase-payment" disabled', false)
        ->assertSee('Nov 29, 2026')
        ->assertSee('Nov 30, 2026')
        ->assertSee('200.00')
        ->assertSee('100.00')
        ->assertSee('Delete')
        ->assertSee('Payments')
        ->assertSee('will be added to', false)
        ->assertSee('id="confirm-delete-purchase-payment"', false);

    $page = new PurchaseReport;
    $page->mount($purchase);
    $page->openPurchasePayment();

    expect($page->showDuePaymentModal)->toBeTrue()
        ->and($page->due_payment_total)->toBe(150.0);
});

test('a paid purchase report disables add payment', function () {
    [$purchase, , $account] = reportedPurchase($this);

    $purchase->payDue(
        payments: [['account_id' => $account->id, 'amount' => 150]],
        walletPaid: 0,
        date: '2026-12-01',
        note: null,
    );

    config(['app.env' => 'local']);

    $this->get(PurchaseReport::getUrl(['purchase' => $purchase->fresh()]))
        ->assertOk()
        ->assertSee('0.00')
        ->assertSee('id="add-purchase-payment" disabled', false)
        ->assertDontSee('No sales', false);

    $page = new PurchaseReport;
    $page->mount($purchase->fresh());
    $page->openPurchasePayment();

    expect($page->showDuePaymentModal)->toBeFalse();
});

test('deleting a cash payment reverses that spend only', function () {
    [$purchase, $supplier, $account] = reportedPurchase($this);
    $cash = Transition::query()
        ->where('transitionable_id', $purchase->id)
        ->where('amount', 200)
        ->firstOrFail();

    $page = new PurchaseReport;
    $page->mount($purchase);
    $page->openDeletePayment('cash', $cash->id);

    expect($page->showDeletePaymentModal)->toBeTrue()
        ->and($page->delete_payment_amount)->toBe(200.0)
        ->and($page->delete_payment_destination)->toBe('bKash');

    $page->confirmDeletePayment();

    expect($page->showDeletePaymentModal)->toBeFalse();

    $purchase->refresh();
    $supplier->refresh();

    expect((float) $purchase->paid)->toBe(250.0)
        ->and((float) $purchase->due)->toBe(350.0)
        ->and($account->fresh()->current_balance)->toBe('850.00')
        ->and(Transition::query()->whereKey($cash->id)->exists())->toBeFalse()
        ->and(Transition::query()->where('amount', 150)->exists())->toBeTrue()
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Payment)->where('debit', 200)->exists())->toBeTrue()
        ->and((float) SupplierLedger::query()->where('type', SupplierLedgerType::Receipt)->value('credit'))->toBe(200.0)
        ->and($supplier->wallet_balance)->toBe('100.00');
});

test('deleting a wallet payment puts the advance back', function () {
    [$purchase, $supplier, $account] = reportedPurchase($this);
    $wallet = SupplierLedger::query()
        ->where('type', SupplierLedgerType::Wallet)
        ->where('debit', 100)
        ->firstOrFail();

    $page = new PurchaseReport;
    $page->mount($purchase);
    $page->openDeletePayment('wallet', $wallet->id);

    expect($page->showDeletePaymentModal)->toBeTrue()
        ->and($page->delete_payment_amount)->toBe(100.0)
        ->and($page->delete_payment_kind)->toBe('wallet')
        ->and($page->delete_payment_destination)->toBe('the supplier wallet');

    $page->confirmDeletePayment();

    $purchase->refresh();
    $supplier->refresh();
    $note = SupplierLedger::query()
        ->where('type', SupplierLedgerType::Wallet)
        ->where('debit', 0)
        ->where('credit', 0)
        ->first();

    expect((float) $purchase->paid)->toBe(350.0)
        ->and((float) $purchase->due)->toBe(250.0)
        ->and($supplier->wallet_balance)->toBe('200.00')
        ->and($account->fresh()->current_balance)->toBe('650.00')
        ->and(SupplierLedger::query()->whereKey($wallet->id)->where('debit', 100)->exists())->toBeTrue()
        ->and($note?->note)->toContain('Purchase #'.$purchase->bill_no)
        ->and($note?->note)->toContain('(ledger '.$wallet->id.')')
        ->and(collect($page->payments())->contains(fn (array $row): bool => $row['kind'] === 'wallet' && $row['id'] === $wallet->id))->toBeFalse()
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(2);

    $page->deletePayment('wallet', $wallet->id);

    expect($supplier->fresh()->wallet_balance)->toBe('200.00')
        ->and((float) $purchase->fresh()->paid)->toBe(350.0);
});

test('a supplier wallet payment that was already reversed stays off the report', function () {
    [$purchase, $supplier] = reportedPurchase($this);
    $wallet = SupplierLedger::query()
        ->where('type', SupplierLedgerType::Wallet)
        ->where('debit', 100)
        ->firstOrFail();

    $supplier->ledgers()->create([
        'date' => now()->toDateString(),
        'type' => SupplierLedgerType::Wallet,
        'debit' => 0,
        'credit' => 0,
        'note' => 'Payment deleted — wallet '.money(100).' restored for Purchase #'.$purchase->bill_no,
        'ledgerable_type' => $purchase->getMorphClass(),
        'ledgerable_id' => $purchase->id,
    ]);

    $page = new PurchaseReport;
    $page->mount($purchase->fresh());
    $page->deletePayment('wallet', $wallet->id);

    expect(collect($page->payments())->contains(fn (array $row): bool => $row['kind'] === 'wallet' && $row['id'] === $wallet->id))->toBeFalse()
        ->and($supplier->fresh()->wallet_balance)->toBe('100.00')
        ->and((float) $purchase->fresh()->paid)->toBe(450.0);
});

test('a payment that cannot be deleted stays in place', function () {
    [$purchase, $supplier, $account] = reportedPurchase($this);
    $cash = Transition::query()->where('amount', 200)->firstOrFail();

    $page = new PurchaseReport;
    $page->mount($purchase);
    $page->deletePayment('cash', 0);

    expect((float) $purchase->fresh()->paid)->toBe(450.0)
        ->and((float) $purchase->fresh()->due)->toBe(150.0)
        ->and(Transition::query()->whereKey($cash->id)->exists())->toBeTrue()
        ->and($supplier->fresh()->wallet_balance)->toBe('100.00')
        ->and($account->fresh()->current_balance)->toBe('650.00');
});

test('a purchase report from another shop is not found', function () {
    [$purchase] = reportedPurchase($this);
    $otherTenant = Tenant::query()->create(['name' => 'Other Store']);
    $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->actingAs($otherUser);
    config(['app.env' => 'local']);

    $this->get(PurchaseReport::getUrl(['purchase' => $purchase]))
        ->assertNotFound();
});

/**
 * @return array{0: Purchase, 1: Supplier, 2: Account, 3: Product}
 */
function reportedPurchase(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 200,
    ]);
    $account = Account::query()->create(['name' => 'bKash', 'opening_balance' => 1000]);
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
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 6,
            'qty_in_text' => '6 Pices',
            'purchase_rate' => 100,
            'net_purchase_rate' => 600,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 200]],
        walletPaid: 100,
        note: null,
    );

    $purchase->payDue(
        payments: [['account_id' => $account->id, 'amount' => 150]],
        walletPaid: 0,
        date: '2026-11-30',
        note: 'Due payment',
    );

    return [$purchase->fresh(), $supplier->fresh(), $account->fresh(), $product];
}
