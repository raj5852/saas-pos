<?php

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\AddPurchase;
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
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('a split purchase pays from accounts and the supplier advance', function () {
    [$page, $product, $supplier, $bkash, $nagad] = purchasePage($this, wallet: 200);

    $page->payment_rows = [
        ['account_id' => $bkash->id, 'amount' => '250'],
        ['account_id' => $nagad->id, 'amount' => '200'],
    ];
    $page->use_supplier_wallet = true;
    $page->wallet_pay_amount = '50';
    $page->payment_note = 'Split bill';

    $page->submitPurchase();

    $purchase = Purchase::query()->first();

    expect($purchase)->not->toBeNull()
        ->and($purchase->uuid)->not->toBeEmpty()
        ->and(\Livewire\store($page)->get('redirect'))->toBe(route('a4-invoice.show', $purchase))
        ->and(session('purchase_saved'))->toBe(__('Purchase #:bill saved', ['bill' => $purchase->bill_no]))
        ->and($purchase->is_opening)->toBeFalse()
        ->and($purchase->bill_no)->toBe(1)
        ->and((float) $purchase->payable)->toBe(500.0)
        ->and((float) $purchase->paid)->toBe(500.0)
        ->and((float) $purchase->due)->toBe(0.0)
        ->and($page->lines)->toBe([])
        ->and($page->showPaymentModal)->toBeFalse();

    $detail = $purchase->details()->first();

    expect($detail?->quantity_in_sub_units)->toBe(5)
        ->and($detail?->available_main_sub_qty)->toBe(5)
        ->and((float) $detail?->purchase_rate)->toBe(100.0)
        ->and((float) $detail?->net_purchase_rate)->toBe(500.0);

    $inventory = $product->inventory()->first();

    expect($inventory?->available_stock)->toBe(5)
        ->and($inventory?->purchased)->toBe(5)
        ->and($inventory?->available_stock_in_text)->toBe('5 Pices')
        ->and((float) $inventory?->purchase_value)->toBe(500.0);

    $supplier->refresh();
    $bkash->refresh();
    $nagad->refresh();

    expect($supplier->wallet_balance)->toBe('150.00')
        ->and($bkash->current_balance)->toBe('750.00')
        ->and($nagad->current_balance)->toBe('800.00');

    $ledgers = $supplier->ledgers()->orderBy('id')->get();

    expect($ledgers)->toHaveCount(5)
        ->and($ledgers[1]->type)->toBe(SupplierLedgerType::Purchase)
        ->and((float) $ledgers[1]->credit)->toBe(500.0)
        ->and($ledgers[1]->particulars())->toBe('Purchase #1 — Split bill')
        ->and($ledgers[2]->type)->toBe(SupplierLedgerType::Payment)
        ->and((float) $ledgers[2]->debit)->toBe(250.0)
        ->and($ledgers[3]->type)->toBe(SupplierLedgerType::Payment)
        ->and((float) $ledgers[3]->debit)->toBe(200.0)
        ->and($ledgers[3]->balance)->toBe('-150.00')
        ->and($ledgers[4]->type)->toBe(SupplierLedgerType::Wallet)
        ->and((float) $ledgers[4]->debit)->toBe(50.0)
        ->and($ledgers[4]->balance)->toBe('-150.00')
        ->and($ledgers[4]->particulars())->toBe('Supplier wallet — Split bill')
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(2);
});

test('purchase save uses the payment amounts passed from the modal', function () {
    [$page, $product, $supplier, $bkash, $nagad] = purchasePage($this, wallet: 200);

    $page->submitPurchase(
        [
            ['account_id' => $bkash->id, 'amount' => '250'],
            ['account_id' => $nagad->id, 'amount' => '200'],
        ],
        '50',
        true,
    );

    $purchase = Purchase::query()->first();

    expect($purchase)->not->toBeNull()
        ->and((float) $purchase->paid)->toBe(500.0)
        ->and((float) $purchase->due)->toBe(0.0)
        ->and($supplier->refresh()->wallet_balance)->toBe('150.00');
});

test('a supplier wallet payment above the advance does not save the purchase', function () {
    [$page] = purchasePage($this, wallet: 30);

    $page->use_supplier_wallet = true;
    $page->wallet_pay_amount = '50';
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);
});

test('a purchase of 50 lines saves and a 51st line is refused', function () {
    [, $product, $supplier, $account] = purchasePage($this, wallet: 0);
    $line = [
        'product_id' => $product->id,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'purchase_rate' => 10,
        'net_purchase_rate' => 10,
    ];

    Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: array_fill(0, 50, $line),
        payments: [['account_id' => $account->id, 'amount' => 500]],
        walletPaid: 0,
        note: null,
    );

    expect(Purchase::query()->count())->toBe(1)
        ->and($product->inventory()->first()?->available_stock)->toBe(50);

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: array_fill(0, 51, $line),
        payments: [],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'A purchase can include at most 50 products.');

    expect(Purchase::query()->count())->toBe(1);
});

test('a zero quantity or a zero bill total does not save the purchase', function () {
    [$page] = purchasePage($this, wallet: 0);
    $page->lines[0]['qty_main'] = 0;
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0)
        ->and($page->lines[0]['qty_main'])->toBe(0);

    [$page, $product, $supplier, $account] = purchasePage($this, wallet: 0);

    expect(fn () => Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 0,
            'net_purchase_rate' => 0,
        ]],
        payments: [],
        walletPaid: 0,
        note: null,
    ))->toThrow(InvalidArgumentException::class, 'Enter a valid amount');

    expect(Purchase::query()->count())->toBe(0)
        ->and($account->fresh()->current_balance)->toBe('1000.00');
});

test('a purchase with an impossible quantity rate note or date is not saved', function () {
    [$page] = purchasePage($this, wallet: 0);
    $page->lines[0]['qty_main'] = 1_000_000;
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);

    [$page] = purchasePage($this, wallet: 0);
    $page->lines[0]['rate'] = 'not-a-rate';
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);

    [$page] = purchasePage($this, wallet: 0);
    $page->payment_rows = [
        ['account_id' => 1, 'amount' => '10000000000'],
    ];
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);

    [$page] = purchasePage($this, wallet: 0);
    $page->payment_note = str_repeat('a', 1001);
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);

    [$page] = purchasePage($this, wallet: 0);
    $page->purchase_date = 'not-a-date';
    $page->submitPurchase();

    expect(Purchase::query()->count())->toBe(0);
});

test('a purchase date from the date picker is saved as that calendar day', function () {
    [$page, , , $bkash] = purchasePage($this, wallet: 0);
    $page->purchase_date = '2026-11-29 00:00:00';
    $page->payment_rows = [
        ['account_id' => $bkash->id, 'amount' => '500'],
    ];

    $page->submitPurchase();

    $purchase = Purchase::query()->first();

    expect($purchase)->not->toBeNull()
        ->and($purchase->date->toDateString())->toBe('2026-11-29')
        ->and($page->purchase_date)->toBe('2026-11-29');
});

test('an unpaid purchase keeps the due and leaves the supplier wallet unchanged', function () {
    [$page, $product, $supplier, $bkash] = purchasePage($this, wallet: 200);

    $page->payment_rows = [
        ['account_id' => $bkash->id, 'amount' => '0'],
    ];
    $page->submitPurchase();

    $purchase = Purchase::query()->first();
    $supplier->refresh();

    expect($purchase)->not->toBeNull()
        ->and((float) $purchase->paid)->toBe(0.0)
        ->and((float) $purchase->due)->toBe(500.0)
        ->and($supplier->wallet_balance)->toBe('200.00')
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Wallet)->count())->toBe(0)
        ->and($supplier->ledgers()->where('type', SupplierLedgerType::Payment)->count())->toBe(0)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(0)
        ->and($product->inventory()->first()?->available_stock)->toBe(5);
});

test('purchase value uses the bill rate when the product cost is zero', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $supplier = Supplier::query()->create(['name' => 'Rahim Store', 'wallet_balance' => 0]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 100]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'p3',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 5,
        'purchase_cost' => 0,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    Purchase::record(
        supplier: $supplier,
        date: '2026-11-29',
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 6,
            'qty_in_text' => '6 Pices',
            'purchase_rate' => 2,
            'net_purchase_rate' => 12,
        ]],
        payments: [['account_id' => $account->id, 'amount' => 12]],
        walletPaid: 0,
        note: null,
    );

    expect((float) $product->inventory()->value('purchase_value'))->toBe(12.0);
});

/**
 * @return array{0: AddPurchase, 1: Product, 2: Supplier, 3: Account, 4: Account}
 */
function purchasePage(object $test, float $wallet): array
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
    $nagad = Account::query()->create(['name' => 'Nagad', 'opening_balance' => 1000]);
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

    $page = new AddPurchase;
    $page->supplier_id = $supplier->id;
    $page->purchase_date = '2026-11-29';
    $page->lines = [[
        'product_id' => $product->id,
        'product_name' => 'Rice',
        'rate' => '100.00',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 5,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 5,
        'qty_in_text' => '5 Pices',
        'sub_total' => '500.00',
    ]];

    return [$page, $product, $supplier, $bkash, $nagad];
}
