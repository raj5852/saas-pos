<?php

use App\Enums\CustomerLedgerType;
use App\Filament\Pages\Pos;
use App\Models\Account;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BulkSmsBdGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('append product line by code adds sale line with sale price', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => '2 inc pipe',
        'product_code' => '0000000016',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 30,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 10, subOpening: 0),
    );

    $page = new Pos;
    $page->appendProductLineByCode('0000000016');

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_id'])->toBe($product->id)
        ->and($page->lines[0]['rate'])->toBe('40.00')
        ->and($page->lines[0]['sub_total'])->toBe('40.00')
        ->and($page->barcodeInput)->toBe('');

    $page->appendProductLineByCode('16');

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['qty_main'])->toBe(2)
        ->and($page->lines[0]['sub_total'])->toBe('80.00');
});

test('product name search returns matching products', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => 'Basmati Rice 5kg',
        'product_code' => '0000000042',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 650,
        'purchase_cost' => 500,
        'tenant_id' => $tenant->id,
    ]);

    $page = new Pos;

    expect($page->searchProducts(''))->toBe([])
        ->and($page->searchProducts('Basmati'))->toBe([
            ['id' => $product->id, 'label' => 'Basmati Rice 5kg · 0000000042'],
        ])
        ->and($page->searchProducts('0000000042')[0]['id'])->toBe($product->id);
});

test('zero stock blocks the product and shows no line', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => 'Empty item',
        'product_code' => '0000000099',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 0, subOpening: 0),
    );

    $page = new Pos;
    $page->appendProductLine($product->id);

    expect($page->lines)->toBe([]);
});

test('quantity above available stock stays as entered and is refused', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $product = Product::query()->create([
        'product_name' => 'Limited item',
        'product_code' => '0000000005',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 20,
        'purchase_cost' => 10,
        'tenant_id' => $tenant->id,
    ]);

    $product->inventory()->create(
        $product->openingInventoryAttributes(mainOpening: 5, subOpening: 0),
    );

    $page = new Pos;
    $page->appendProductLine($product->id);
    $page->lines[0]['qty_main'] = 6;

    expect($page->syncLineTotals())->toBe('Sale quantity exceeds available stock.')
        ->and($page->lines[0]['qty_main'])->toBe(6);
});

test('pos selects the walk-in customer and leaves that customer out of search', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $default = Customer::query()->create([
        'name' => 'Walk-in customer',
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

    $rahim = Customer::query()->create([
        'name' => 'Rahim Store',
        'is_default' => false,
        'tenant_id' => $tenant->id,
    ]);

    $page = new Pos;
    $page->mount();

    expect($page->customer_id)->toBe($default->id)
        ->and($page->selectedCustomerName)->toBe('Walk-in customer')
        ->and($page->searchCustomers(null))->toBe([$rahim->id => 'Rahim Store'])
        ->and($page->searchCustomers('Walk'))->toBe([])
        ->and($page->searchCustomers('Rahim'))->toBe([$rahim->id => 'Rahim Store']);
});

test('saving a customer from pos selects the new customer', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $page = new Pos;
    $page->new_customer_name = 'Karim Store';
    $page->new_customer_email = 'karim@example.com';
    $page->new_customer_phone = '01712223344';
    $page->new_customer_address = 'Dhaka';
    $page->new_customer_note = 'Walk-in';
    $page->new_customer_opening_receivable = '150';
    $page->new_customer_opening_payable = '20';
    $page->saveCustomer();

    $customer = Customer::query()->where('name', 'Karim Store')->first();

    $ledger = $customer?->ledgers()->first();

    expect($customer)->not->toBeNull()
        ->and($customer->email)->toBe('karim@example.com')
        ->and($customer->phone)->toBe('01712223344')
        ->and($customer->wallet_balance)->toBe('130.00')
        ->and($customer->is_default)->toBeFalse()
        ->and($page->customer_id)->toBe($customer->id)
        ->and($page->selectedCustomerName)->toBe('Karim Store')
        ->and($page->showCustomerModal)->toBeFalse()
        ->and($customer->ledgers()->count())->toBe(1)
        ->and($ledger->type)->toBe(CustomerLedgerType::Opening)
        ->and($ledger->credit)->toBe('130.00')
        ->and($ledger->debit)->toBe('0.00');
});

test('pos add customer modal shows a phone input', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $this->get(Pos::getUrl())
        ->assertOk()
        ->assertSee('id="new_customer_phone"', false)
        ->assertSee(__('Phone'));
});

test('customer search returns at most twenty results', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    foreach (range(1, 25) as $number) {
        Customer::query()->create([
            'name' => sprintf('Customer %02d', $number),
            'tenant_id' => $tenant->id,
        ]);
    }

    expect((new Pos)->searchCustomers(null))->toHaveCount(20)
        ->and((new Pos)->searchCustomers('Customer'))->toHaveCount(20);
});

test('pos product cards show sale price stock and image', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $soap = Product::query()->create([
        'product_name' => 'Lux soap',
        'product_code' => '0000000012',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 30,
        'product_image' => 'products/soap.webp',
        'tenant_id' => $tenant->id,
    ]);
    $soap->inventory()->create($soap->openingInventoryAttributes(mainOpening: 10, subOpening: 0));

    Product::query()->create([
        'product_name' => 'Empty bottle',
        'product_code' => '0000000099',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 25,
        'purchase_cost' => 10,
        'tenant_id' => $tenant->id,
    ]);

    $cards = collect((new Pos)->productCards()->items())->keyBy('name');

    expect($cards['Lux soap']['price'])->toBe('40.00')
        ->and($cards['Lux soap']['stock'])->toBe('10 Pices')
        ->and($cards['Lux soap']['code'])->toBe('0000000012')
        ->and($cards['Lux soap']['category_id'])->toBe($category->id)
        ->and($cards['Lux soap']['image_url'])->toContain('products/soap.webp')
        ->and($cards['Empty bottle']['image_url'])->toContain('images/404-product.jpg')
        ->and($cards['Empty bottle']['stock'])->toBe('0 Pices')
        ->and(collect((new Pos)->productCategories())->pluck('name')->all())->toBe(['Grocery']);
});

test('pos product grid pages twelve products and filters on the server', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $grocery = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $hardware = Category::query()->create(['name' => 'Hardware', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    foreach (range(1, 13) as $number) {
        Product::query()->create([
            'product_name' => sprintf('Grocery item %02d', $number),
            'product_code' => sprintf('%010d', $number),
            'category_id' => $grocery->id,
            'unit_id' => $unit->id,
            'main_unit_name' => 'Pices',
            'sale_price' => 10,
            'purchase_cost' => 5,
            'tenant_id' => $tenant->id,
        ]);
    }

    Product::query()->create([
        'product_name' => 'Steel pipe',
        'product_code' => '0000000099',
        'category_id' => $hardware->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 80,
        'purchase_cost' => 50,
        'tenant_id' => $tenant->id,
    ]);

    $page = new Pos;
    $firstPage = $page->productCards();

    expect($firstPage->perPage())->toBe(12)
        ->and($firstPage)->toHaveCount(12)
        ->and($firstPage->total())->toBe(14)
        ->and($firstPage->lastPage())->toBe(2);

    $page->setPage(2);

    expect(collect($page->productCards()->items())->pluck('name')->all())->toBe([
        'Grocery item 13',
        'Steel pipe',
    ]);

    $page->productSearch = 'pipe';
    $page->resetPage();

    expect(collect($page->productCards()->items())->pluck('name')->all())->toBe(['Steel pipe']);

    $page->productSearch = '';
    $page->productCategoryId = (string) $hardware->id;

    expect(collect($page->productCards()->items())->pluck('name')->all())->toBe(['Steel pipe']);
});

test('pos payment modal uses the cart total and discount', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $account = Account::query()->create([
        'name' => 'Cash Counter',
        'opening_balance' => 0,
    ]);

    $product = Product::query()->create([
        'product_name' => 'Lux soap',
        'product_code' => '0000000012',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 30,
        'tenant_id' => $tenant->id,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(mainOpening: 5, subOpening: 0));

    $page = new Pos;
    $page->attemptPayment();

    expect($page->showPaymentModal)->toBeFalse();

    $page->appendProductLine($product->id);
    $page->attemptPayment();

    expect($page->showPaymentModal)->toBeTrue()
        ->and($page->payment_item_count)->toBe(1)
        ->and($page->payment_total_receivable)->toBe(40.0)
        ->and($page->payment_account_id)->toBe($account->id)
        ->and($page->payment_rows)->toBe([[
            'account_id' => (string) $account->id,
            'amount' => '',
        ]])
        ->and($page->customer_advance)->toBe(0.0)
        ->and($page->use_customer_wallet)->toBeFalse();

    $page->payment_discount = '10';

    expect($page->receivableAfterDiscount())->toBe(30.0);

    $page->payment_discount = '10%';

    expect($page->receivableAfterDiscount())->toBe(36.0);

    $page->payment_discount = '50';

    expect($page->receivableAfterDiscount())->toBe(0.0);

    $page->payment_discount = '10%';
    $page->applyFullPayment();

    expect($page->pay_amount)->toBe('36.00')
        ->and($page->paymentBalance())->toBe(0.0);

    $page->submitOrder(app(BulkSmsBdGateway::class), '10%', '36');

    expect($page->showPaymentModal)->toBeTrue()
        ->and(Order::query()->count())->toBe(0);
});

test('pos payment uses the customer advance and rejects a wallet amount above it', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);
    $unit = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);

    $this->actingAs($user);

    Account::query()->create([
        'name' => 'Cash Counter',
        'opening_balance' => 0,
    ]);

    $customer = Customer::query()->create([
        'name' => 'Rahim Store',
        'wallet_balance' => -80,
        'is_default' => true,
        'tenant_id' => $tenant->id,
    ]);

    $product = Product::query()->create([
        'product_name' => 'Lux soap',
        'product_code' => '0000000013',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 40,
        'purchase_cost' => 30,
        'tenant_id' => $tenant->id,
    ]);
    $product->inventory()->create($product->openingInventoryAttributes(mainOpening: 5, subOpening: 0));

    $page = new Pos;
    $page->mount();
    $page->appendProductLine($product->id);
    $page->attemptPayment();

    expect($page->customer_id)->toBe($customer->id)
        ->and($page->customer_advance)->toBe(80.0);

    $page->submitOrder(app(BulkSmsBdGateway::class), '0', null, $page->payment_rows, '100', true);

    expect($page->showPaymentModal)->toBeTrue()
        ->and($page->use_customer_wallet)->toBeTrue()
        ->and($page->wallet_pay_amount)->toBe('100');
});

test('append product line by code ignores blank input', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $this->actingAs($user);

    $page = new Pos;
    $page->appendProductLineByCode('   ');

    expect($page->lines)->toBe([]);
});
