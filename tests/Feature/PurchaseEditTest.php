<?php

use App\Enums\SupplierLedgerType;
use App\Enums\TransitionType;
use App\Filament\Pages\PurchaseEdit;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Tenant;
use App\Models\Transition;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;

uses(RefreshDatabase::class);

test('the edit page shows the purchase and its rate', function () {
    ['purchase' => $purchase] = purchaseEditFixture($this, 1000);

    config(['app.env' => 'local']);

    $this->get(PurchaseEdit::getUrl(['purchase' => $purchase]))
        ->assertOk()
        ->assertSee('Edit purchase')
        ->assertSee('Rahim Store')
        ->assertSee('Rice')
        ->assertSee('Pices')
        ->assertSee('100.00')
        ->assertSee('Update')
        ->assertSee('Are you sure?')
        ->assertSee('Pay')
        ->assertSee('Refund')
        ->assertSee('Add account')
        ->assertSee('max="999999"', false)
        ->assertSee('max="9999999999.99"', false)
        ->assertSee('A purchase can include at most 50 products.', false);
});

test('a guest is sent to the panel login from the purchase edit page', function () {
    ['purchase' => $purchase] = purchaseEditFixture($this, 1000);

    auth()->logout();

    config(['app.env' => 'local']);

    $this->get(PurchaseEdit::getUrl(['purchase' => $purchase]))
        ->assertRedirect(route('filament.user.auth.login'));
});

test('raising a paid bill to 1500 pays the extra 500', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 1000);
    $line = purchaseEditLine($purchase, $product, 10, 150);

    expect($purchase->revisionPreview([$line]))->toBe([
        'mode' => 'pay',
        'amount' => 500.0,
    ]);

    $purchase->revise([$line], [
        ['account_id' => $account->id, 'amount' => 500],
    ]);

    $purchase->refresh();

    expect($purchase->payable)->toBe('1500.00')
        ->and($purchase->paid)->toBe('1500.00')
        ->and($purchase->due)->toBe('0.00')
        ->and($account->fresh()->current_balance)->toBe('3500.00')
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10)
        ->and($product->inventory?->fresh()?->purchase_value)->toBe('1500.00')
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(2)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Purchase)->where('credit', 500)->count())->toBe(1)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Payment)->where('debit', 500)->count())->toBe(1);
});

test('editing a partly paid bill down to 800 leaves the account alone', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 100);
    $line = purchaseEditLine($purchase, $product, 10, 80);

    expect($purchase->revisionPreview([$line]))->toBe([
        'mode' => 'save',
        'amount' => 0.0,
    ]);

    $purchase->revise([$line]);

    $purchase->refresh();

    expect($purchase->payable)->toBe('800.00')
        ->and($purchase->paid)->toBe('100.00')
        ->and($purchase->due)->toBe('700.00')
        ->and($account->fresh()->current_balance)->toBe('4900.00')
        ->and(Transition::query()->where('type', TransitionType::Received)->count())->toBe(0)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Purchase)->where('debit', 200)->count())->toBe(1)
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10);
});

test('editing a fully paid bill down to 800 returns the extra 200 to the account', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 1000);
    $line = purchaseEditLine($purchase, $product, 10, 80);

    expect($purchase->revisionPreview([$line]))->toBe([
        'mode' => 'refund',
        'amount' => 200.0,
    ]);

    $purchase->revise([$line], [], $account->id);

    $purchase->refresh();
    $received = Transition::query()->where('type', TransitionType::Received)->where('transitionable_type', $purchase->getMorphClass())->first();

    expect($purchase->payable)->toBe('800.00')
        ->and($purchase->paid)->toBe('800.00')
        ->and($purchase->due)->toBe('0.00')
        ->and($account->fresh()->current_balance)->toBe('4200.00')
        ->and($received?->amount)->toBe('200.00')
        ->and($received?->transitionable_id)->toBe($purchase->id)
        ->and(Transition::query()->where('type', TransitionType::Spent)->count())->toBe(1)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Receipt)->where('credit', 200)->count())->toBe(1)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Purchase)->where('debit', 200)->count())->toBe(1)
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10);
});

test('a default supplier purchase cannot be edited', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 1000, true);

    config(['app.env' => 'local']);

    $this->get(PurchaseEdit::getUrl(['purchase' => $purchase]))
        ->assertOk()
        ->assertSee('Cannot update: the default supplier cannot be edited.');

    expect(fn () => $purchase->revise([purchaseEditLine($purchase, $product, 10, 150)], [
        ['account_id' => $account->id, 'amount' => 500],
    ]))->toThrow(InvalidArgumentException::class, 'Cannot update: the default supplier cannot be edited.');

    expect($purchase->fresh()->payable)->toBe('1000.00')
        ->and($account->fresh()->current_balance)->toBe('4000.00')
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10);
});

test('a revised purchase with more than 50 lines is refused', function () {
    ['purchase' => $purchase, 'product' => $product] = purchaseEditFixture($this, 1000);
    $line = purchaseEditLine($purchase, $product, 10, 100);

    expect(fn () => $purchase->revise(array_fill(0, 51, $line)))
        ->toThrow(InvalidArgumentException::class, 'A purchase can include at most 50 products.');

    expect($purchase->fresh()->payable)->toBe('1000.00');
});

test('a revised bill whose total is zero is refused', function () {
    ['purchase' => $purchase, 'product' => $product] = purchaseEditFixture($this, 1000);

    expect(fn () => $purchase->revise([purchaseEditLine($purchase, $product, 10, 0)]))
        ->toThrow(InvalidArgumentException::class, 'Enter a valid amount');

    expect($purchase->fresh()->payable)->toBe('1000.00');
});

test('a line whose stock has been sold cannot be reduced below that quantity', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 1000);
    $detail = $purchase->details()->firstOrFail();
    $detail->update([
        'available_main_sub_qty' => 6,
        'sold_main_sub_qty' => 4,
    ]);

    expect(fn () => $purchase->revise([purchaseEditLine($purchase, $product, 3, 100)]))->toThrow(
        InvalidArgumentException::class,
        'Cannot update: purchase stock has been used.',
    );

    expect($purchase->fresh()->payable)->toBe('1000.00')
        ->and((int) $detail->fresh()->available_main_sub_qty)->toBe(6)
        ->and($product->inventory?->fresh()?->available_stock)->toBe(10)
        ->and($account->fresh()->current_balance)->toBe('4000.00');
});

test('raising the quantity adds stock and lowering it removes only the unused part', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditFixture($this, 1000);

    $purchase->revise([purchaseEditLine($purchase, $product, 12, 100)], [
        ['account_id' => $account->id, 'amount' => 200],
    ]);

    $detail = $purchase->details()->firstOrFail();

    expect($product->inventory?->fresh()?->available_stock)->toBe(12)
        ->and((int) $detail->fresh()->quantity_in_sub_units)->toBe(12)
        ->and((int) $detail->fresh()->available_main_sub_qty)->toBe(12)
        ->and($purchase->fresh()->payable)->toBe('1200.00');

    $purchase->refresh();
    $purchase->revise([purchaseEditLine($purchase, $product, 8, 100)], [], $account->id);

    expect($product->inventory?->fresh()?->available_stock)->toBe(8)
        ->and((int) $detail->fresh()->quantity_in_sub_units)->toBe(8)
        ->and((int) $detail->fresh()->available_main_sub_qty)->toBe(8)
        ->and($purchase->fresh()->payable)->toBe('800.00')
        ->and($purchase->fresh()->paid)->toBe('800.00')
        ->and($account->fresh()->current_balance)->toBe('4200.00');
});

test('advance used on the purchase goes back before cash returns to the account', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account, 'supplier' => $supplier] = purchaseEditFixture($this, 800, false, 200, 200);
    $line = purchaseEditLine($purchase, $product, 10, 70);

    expect($purchase->revisionPreview([$line]))->toBe([
        'mode' => 'refund',
        'amount' => 100.0,
    ]);

    $purchase->revise([$line], [], $account->id);

    expect($purchase->fresh()->payable)->toBe('700.00')
        ->and($purchase->fresh()->paid)->toBe('700.00')
        ->and($purchase->fresh()->due)->toBe('0.00')
        ->and($account->fresh()->current_balance)->toBe('4300.00')
        ->and($supplier->fresh()->wallet_balance)->toBe('200.00')
        ->and(Transition::query()->where('type', TransitionType::Received)->where('amount', 100)->count())->toBe(1)
        ->and(SupplierLedger::query()->where('type', SupplierLedgerType::Wallet)->where('debit', 0)->where('credit', 0)->count())->toBe(1);
});

test('the purchase edit page shows imei tags for an imei line', function () {
    ['purchase' => $purchase] = purchaseEditImeiFixture($this);

    config(['app.env' => 'local']);

    $page = new PurchaseEdit;
    $page->mount($purchase);
    $lines = $page->editLines();

    expect($lines[0]['tracksImeis'])->toBeTrue()
        ->and($lines[0]['imeis'])->toBe(['111111111111111', '222222222222222']);

    $this->get(PurchaseEdit::getUrl(['purchase' => $purchase]))
        ->assertOk()
        ->assertSee('Enter, comma, or paste to add');
});

test('adding an imei on purchase edit raises quantity stock and payable', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditImeiFixture($this);
    $detail = $purchase->details()->firstOrFail();

    $purchase->revise([[
        'purchase_detail_id' => $detail->id,
        'product_id' => $product->id,
        'qty_main' => 3,
        'qty_sub' => 0,
        'rate' => 10000,
        'imeis' => ['111111111111111', '222222222222222', '333333333333333'],
    ]], [
        ['account_id' => $account->id, 'amount' => 10000],
    ]);

    $purchase->refresh();

    expect($purchase->payable)->toBe('30000.00')
        ->and($detail->fresh()->quantity_in_sub_units)->toBe(3)
        ->and($product->inventory()->first()?->available_stock)->toBe(3)
        ->and(ProductImei::query()->where('imei', '333333333333333')->value('is_sold'))->toBeFalse()
        ->and(ProductImei::query()->count())->toBe(3);
});

test('removing an unsold imei on purchase edit lowers quantity and deletes that row', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditImeiFixture($this);
    $detail = $purchase->details()->firstOrFail();

    $purchase->revise([[
        'purchase_detail_id' => $detail->id,
        'product_id' => $product->id,
        'qty_main' => 1,
        'qty_sub' => 0,
        'rate' => 10000,
        'imeis' => ['111111111111111'],
    ]], [], $account->id);

    expect($purchase->fresh()->payable)->toBe('10000.00')
        ->and($product->inventory()->first()?->available_stock)->toBe(1)
        ->and(ProductImei::query()->where('imei', '111111111111111')->exists())->toBeTrue()
        ->and(ProductImei::query()->where('imei', '222222222222222')->exists())->toBeFalse();
});

test('removing a sold imei on purchase edit is refused', function () {
    ['purchase' => $purchase, 'product' => $product, 'account' => $account] = purchaseEditImeiFixture($this);
    $detail = $purchase->details()->firstOrFail();
    $customer = Customer::query()->create([
        'name' => 'Karim Mia',
        'wallet_balance' => 0,
    ]);

    Order::record(
        customer: $customer,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'main_sub_qty' => 1,
            'qty_in_text' => '1 Pices',
            'price' => 15000,
            'net_amount' => 15000,
            'imeis' => ['111111111111111'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 15000]],
        walletPaid: 0,
        discount: null,
        isFlatDiscount: null,
        discountAmount: 0,
        note: null,
    );

    expect(fn () => $purchase->revise([[
        'purchase_detail_id' => $detail->id,
        'product_id' => $product->id,
        'qty_main' => 1,
        'qty_sub' => 0,
        'rate' => 10000,
        'imeis' => ['222222222222222'],
    ]]))->toThrow(InvalidArgumentException::class, 'This IMEI is already sold');

    expect(ProductImei::query()->where('imei', '111111111111111')->value('is_sold'))->toBeTrue()
        ->and($purchase->fresh()->payable)->toBe('20000.00')
        ->and($product->inventory()->first()?->available_stock)->toBe(1);
});

test('an imei that already exists in the shop is refused on purchase edit', function () {
    ['purchase' => $purchase, 'product' => $product, 'supplier' => $supplier, 'account' => $account] = purchaseEditImeiFixture($this);
    $detail = $purchase->details()->firstOrFail();

    Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 10000,
            'imeis' => ['444444444444444'],
        ]],
        payments: [['account_id' => $account->id, 'amount' => 10000]],
        walletPaid: 0,
        note: null,
    );

    expect(fn () => $purchase->revise([[
        'purchase_detail_id' => $detail->id,
        'product_id' => $product->id,
        'qty_main' => 3,
        'qty_sub' => 0,
        'rate' => 10000,
        'imeis' => ['111111111111111', '222222222222222', '444444444444444'],
    ]]))->toThrow(InvalidArgumentException::class, 'This IMEI already exists');

    expect(ProductImei::query()->where('purchase_id', $purchase->id)->count())->toBe(2)
        ->and($purchase->fresh()->payable)->toBe('20000.00');
});

/**
 * @return array{purchase: Purchase, product: Product, account: Account, supplier: Supplier}
 */
function purchaseEditFixture(object $test, float $paid, bool $defaultSupplier = false, float $walletBalance = 0, float $walletPaid = 0): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'is_default' => $defaultSupplier,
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
        payments: [
            ['account_id' => $account->id, 'amount' => $paid],
        ],
        walletPaid: $walletPaid,
        note: null,
    );

    return [
        'purchase' => $purchase,
        'product' => $product,
        'account' => $account,
        'supplier' => $supplier,
    ];
}

/**
 * @return array{purchase_detail_id: int, product_id: int, qty_main: int, qty_sub: int, rate: float}
 */
function purchaseEditLine(Purchase $purchase, Product $product, int $qtyMain, float $rate): array
{
    return [
        'purchase_detail_id' => $purchase->details()->firstOrFail()->id,
        'product_id' => $product->id,
        'qty_main' => $qtyMain,
        'qty_sub' => 0,
        'rate' => $rate,
    ];
}

/**
 * @return array{purchase: Purchase, product: Product, account: Account, supplier: Supplier}
 */
function purchaseEditImeiFixture(object $test): array
{
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $test->actingAs($user);

    $supplier = Supplier::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => 0,
    ]);
    $account = Account::query()->create(['name' => 'Cash', 'opening_balance' => 50000]);
    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 10000,
        'has_imei' => true,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(0, 0));

    $purchase = Purchase::record(
        supplier: $supplier,
        date: now()->toDateString(),
        lines: [[
            'product_id' => $product->id,
            'quantity_in_sub_units' => 2,
            'qty_in_text' => '2 Pices',
            'purchase_rate' => 10000,
            'net_purchase_rate' => 20000,
            'imeis' => ['111111111111111', '222222222222222'],
        ]],
        payments: [
            ['account_id' => $account->id, 'amount' => 20000],
        ],
        walletPaid: 0,
        note: null,
    );

    return [
        'purchase' => $purchase,
        'product' => $product,
        'account' => $account,
        'supplier' => $supplier,
    ];
}
