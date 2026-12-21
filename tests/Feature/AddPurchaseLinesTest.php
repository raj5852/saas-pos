<?php

use App\Filament\Pages\AddPurchase;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('append product line adds row with purchase cost rate and default qty', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);

    $product = Product::query()->create([
        'product_name' => 'Sugar',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 9.5,
        'tenant_id' => $tenant->id,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_name'])->toBe('Sugar')
        ->and($page->lines[0]['rate'])->toBe('9.50')
        ->and($page->lines[0]['has_sub_unit'])->toBeFalse()
        ->and($page->lines[0]['qty_main'])->toBe(1)
        ->and($page->lines[0]['has_imei'])->toBeFalse()
        ->and($page->lines[0]['imeis'])->toBe([])
        ->and($page->lines[0]['sub_total'])->toBe('9.50')
        ->and($page->grandTotal())->toBe(9.5);
});

test('append product line increments qty when same product is selected again', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);

    $product = Product::query()->create([
        'product_name' => 'Salt',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 5,
        'purchase_cost' => 4,
        'tenant_id' => $tenant->id,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);
    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['qty_main'])->toBe(2)
        ->and($page->lines[0]['sub_total'])->toBe('8.00')
        ->and($page->grandTotal())->toBe(8.0);
});

test('append product line with sub unit stores dual qty fields', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $pieces = Unit::query()->create(['unit_name' => 'Pices', 'tenant_id' => $tenant->id]);
    $dozen = Unit::query()->create([
        'unit_name' => 'Dozon',
        'related_to_unit' => $pieces->id,
        'operator' => '*',
        'related_by_value' => 12,
        'tenant_id' => $tenant->id,
    ]);
    $category = Category::query()->create(['name' => 'Grocery', 'tenant_id' => $tenant->id]);

    $product = Product::query()->create([
        'product_name' => 'Eggs',
        'category_id' => $category->id,
        'unit_id' => $dozen->id,
        'sub_unit' => $pieces->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'unit_operator' => '*',
        'related_by_value' => 12,
        'sale_price' => 50,
        'purchase_cost' => 40,
        'tenant_id' => $tenant->id,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);

    expect($page->lines[0]['has_sub_unit'])->toBeTrue()
        ->and($page->lines[0]['qty_main'])->toBe(1)
        ->and($page->lines[0]['qty_sub'])->toBe(0)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(12)
        ->and($page->lines[0]['sub_total'])->toBe('40.00');
});

test('a purchase accepts 50 products and refuses the next new one', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $onBill = Product::query()->create([
        'product_name' => 'On bill',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);
    $extra = Product::query()->create([
        'product_name' => 'Extra',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    $lines = [[
        'product_id' => $onBill->id,
        'product_name' => 'On bill',
        'rate' => '8.00',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 1,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 1,
        'qty_in_text' => '1 Pices',
        'sub_total' => '8.00',
    ]];

    for ($offset = 1; $offset <= 49; $offset++) {
        $lines[] = [
            'product_id' => $onBill->id + $extra->id + $offset,
            'qty_main' => 1,
        ];
    }

    $page = new AddPurchase;
    $page->lines = $lines;
    $page->appendProductLine($extra->id);

    expect($page->lines)->toHaveCount(50);

    $page->appendProductLine($onBill->id);

    expect($page->lines)->toHaveCount(50)
        ->and($page->lines[0]['qty_main'])->toBe(2);
});

test('remove line drops row and recalculates grand total', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);

    $first = Product::query()->create([
        'product_name' => 'Item A',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 10,
        'tenant_id' => $tenant->id,
    ]);

    $second = Product::query()->create([
        'product_name' => 'Item B',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 5,
        'purchase_cost' => 5,
        'tenant_id' => $tenant->id,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($first->id);
    $page->appendProductLine($second->id);
    $page->removeLine(0);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['product_name'])->toBe('Item B')
        ->and($page->grandTotal())->toBe(5.0);
});

test('sync line totals normalizes dual qty rate sub totals and qty text', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $dozen = Unit::query()->create(['unit_name' => 'Dozon']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Eggs',
        'category_id' => $category->id,
        'unit_id' => $dozen->id,
        'main_unit_name' => 'Dozon',
        'sub_unit_name' => 'Pices',
        'related_by_value' => 12,
        'sale_price' => 50,
        'purchase_cost' => 40,
    ]);

    $page = new AddPurchase;
    $page->lines = [
        [
            'product_id' => $product->id,
            'product_name' => 'Fake name',
            'rate' => '40',
            'has_sub_unit' => true,
            'main_unit_name' => 'Dozon',
            'sub_unit_name' => 'Pices',
            'related_by_value' => 2,
            'qty_main' => 2,
            'qty_sub' => 14,
            'quantity_in_sub_units' => 0,
            'qty_in_text' => '',
            'sub_total' => '0.00',
        ],
    ];

    $page->syncLineTotals();

    expect($page->lines[0]['product_name'])->toBe('Eggs')
        ->and($page->lines[0]['related_by_value'])->toBe(12)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(38)
        ->and($page->lines[0]['qty_in_text'])->toBe('3 Dozon 2 Pices')
        ->and($page->lines[0]['sub_total'])->toBe('126.67')
        ->and($page->grandTotal())->toBe(126.67);
});

test('payment due amount reflects pay amount', function () {
    $page = new AddPurchase;
    $page->lines = [
        [
            'product_id' => 1,
            'product_name' => 'Test',
            'rate' => '100.00',
            'has_sub_unit' => false,
            'main_unit_name' => 'Pices',
            'sub_unit_name' => null,
            'related_by_value' => null,
            'qty_main' => 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'sub_total' => '100.00',
        ],
    ];

    $page->payment_rows = [
        ['account_id' => 1, 'amount' => '40'],
    ];

    expect($page->paymentDueAmount())->toBe(60.0);

    $page->applyFullPayment();

    expect($page->payment_rows[0]['amount'])->toBe('100.00')
        ->and($page->wallet_pay_amount)->toBe('')
        ->and($page->paymentDueAmount())->toBe(0.0);
});

test('fill due puts the unpaid remainder on that account row', function () {
    $page = new AddPurchase;
    $page->lines = [
        [
            'product_id' => 1,
            'product_name' => 'Test',
            'rate' => '100.00',
            'has_sub_unit' => false,
            'main_unit_name' => 'Pices',
            'sub_unit_name' => null,
            'related_by_value' => null,
            'qty_main' => 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'sub_total' => '500.00',
        ],
    ];
    $page->payment_rows = [
        ['account_id' => 1, 'amount' => '100'],
        ['account_id' => 2, 'amount' => ''],
    ];
    $page->use_supplier_wallet = true;
    $page->wallet_pay_amount = '50';

    $page->fillRemainingOnRow(1);

    expect($page->payment_rows[1]['amount'])->toBe('350.00')
        ->and($page->paymentDueAmount())->toBe(0.0);
});

test('payment validation requires supplier before lines', function () {
    $page = new AddPurchase;

    expect($page->paymentValidationMessage())->toBe('Please select supplier first');

    $page->supplier_id = 1;

    expect($page->paymentValidationMessage())->toBe('Please select product first');
});

test('payment summary reflects line count and grand total', function () {
    $page = new AddPurchase;
    $page->lines = [
        [
            'product_id' => 1,
            'product_name' => 'A',
            'rate' => '10.00',
            'has_sub_unit' => false,
            'main_unit_name' => 'Pices',
            'sub_unit_name' => null,
            'related_by_value' => null,
            'qty_main' => 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'sub_total' => '10.00',
        ],
        [
            'product_id' => 2,
            'product_name' => 'B',
            'rate' => '20.00',
            'has_sub_unit' => false,
            'main_unit_name' => 'Pices',
            'sub_unit_name' => null,
            'related_by_value' => null,
            'qty_main' => 2,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 2,
            'qty_in_text' => '2 Pices',
            'sub_total' => '40.00',
        ],
    ];

    expect($page->paymentSummary())->toBe([
        'paying_items' => 2,
        'total_payable' => 50.0,
        'due' => 50.0,
    ]);
});

test('payment validation passes when supplier and lines are present', function () {
    $page = new AddPurchase;
    $page->supplier_id = 1;
    $page->lines = [
        [
            'product_id' => 1,
            'product_name' => 'Test',
            'rate' => '10.00',
            'has_sub_unit' => false,
            'main_unit_name' => 'Pices',
            'sub_unit_name' => null,
            'related_by_value' => null,
            'qty_main' => 1,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 1,
            'qty_in_text' => '1 Pices',
            'sub_total' => '10.00',
        ],
    ];

    expect($page->paymentValidationMessage())->toBeNull();
});

test('sync line totals rejects a zero quantity without raising it to one', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    $page = new AddPurchase;
    $page->lines = [[
        'product_id' => $product->id,
        'product_name' => 'Rice',
        'rate' => '10.00',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 0,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 0,
        'qty_in_text' => '',
        'sub_total' => '0.00',
    ]];

    expect($page->syncLineTotals())->toBe('Enter a valid quantity')
        ->and($page->lines[0]['qty_main'])->toBe(0)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(0);
});

test('sync line totals names money when the line total is too high', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Rice',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 10,
        'purchase_cost' => 8,
    ]);

    $page = new AddPurchase;
    $page->lines = [[
        'product_id' => $product->id,
        'product_name' => 'Rice',
        'rate' => '9999999999.99',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 2,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 2,
        'qty_in_text' => '2 Pices',
        'sub_total' => '0.00',
    ]];

    expect($page->syncLineTotals())->toBe('Enter a valid amount');
});

test('sync line totals normalizes single unit qty rate and sub totals', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Grocery']);
    $product = Product::query()->create([
        'product_name' => 'Test',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 12,
        'purchase_cost' => 10,
    ]);

    $page = new AddPurchase;
    $page->lines = [
        [
            'product_id' => $product->id,
            'product_name' => 'Test',
            'rate' => '10.5',
            'has_sub_unit' => true,
            'main_unit_name' => 'Box',
            'sub_unit_name' => 'Pices',
            'related_by_value' => 10,
            'qty_main' => 3,
            'qty_sub' => 0,
            'quantity_in_sub_units' => 0,
            'qty_in_text' => '',
            'sub_total' => '0.00',
        ],
    ];

    $page->syncLineTotals();

    expect($page->lines[0]['rate'])->toBe('10.50')
        ->and($page->lines[0]['has_sub_unit'])->toBeFalse()
        ->and($page->lines[0]['qty_main'])->toBe(3)
        ->and($page->lines[0]['qty_in_text'])->toBe('3 Pices')
        ->and($page->lines[0]['sub_total'])->toBe('31.50')
        ->and($page->grandTotal())->toBe(31.5);
});

test('imei product line starts with no tags and zero qty', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 12000,
        'has_imei' => true,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['has_imei'])->toBeTrue()
        ->and($page->lines[0]['imeis'])->toBe([])
        ->and($page->lines[0]['qty_main'])->toBe(0)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(0)
        ->and($page->lines[0]['sub_total'])->toBe('0.00')
        ->and($page->imeiFocusIndex)->toBe(0);
});

test('selecting the same imei product again does not raise qty', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Nokia 105',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 2000,
        'purchase_cost' => 1500,
        'has_imei' => true,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);
    $page->lines[0]['imeis'] = ['123456789012345'];
    $page->syncLineTotals();
    $page->appendProductLine($product->id);

    expect($page->lines)->toHaveCount(1)
        ->and($page->lines[0]['imeis'])->toBe(['123456789012345'])
        ->and($page->lines[0]['qty_main'])->toBe(1)
        ->and($page->imeiFocusIndex)->toBe(0);
});

test('sync line totals sets imei qty from the tag count', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Pixel',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'has_imei' => true,
    ]);

    $page = new AddPurchase;
    $page->lines = [[
        'product_id' => $product->id,
        'product_name' => 'Pixel',
        'rate' => '80.00',
        'has_sub_unit' => false,
        'main_unit_name' => 'Pices',
        'sub_unit_name' => null,
        'related_by_value' => null,
        'qty_main' => 9,
        'qty_sub' => 0,
        'quantity_in_sub_units' => 9,
        'qty_in_text' => '9 Pices',
        'sub_total' => '720.00',
        'has_imei' => true,
        'imeis' => ['111111111111111', '222222222222222', '111111111111111', 'abc', '123456789012345678901'],
    ]];

    expect($page->syncLineTotals())->toBeNull()
        ->and($page->lines[0]['imeis'])->toBe(['111111111111111', '222222222222222'])
        ->and($page->lines[0]['qty_main'])->toBe(2)
        ->and($page->lines[0]['quantity_in_sub_units'])->toBe(2)
        ->and($page->lines[0]['qty_in_text'])->toBe('2 Pices')
        ->and($page->lines[0]['sub_total'])->toBe('160.00')
        ->and($page->grandTotal())->toBe(160.0);
});

test('an imei line with no tags is rejected as a zero quantity', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Pixel',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 100,
        'purchase_cost' => 80,
        'has_imei' => true,
    ]);

    $page = new AddPurchase;
    $page->appendProductLine($product->id);

    expect($page->syncLineTotals())->toBe('Enter a valid quantity')
        ->and($page->lines[0]['qty_main'])->toBe(0);
});

test('add purchase shows the imei tag box for an imei product', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $unit = Unit::query()->create(['unit_name' => 'Pices']);
    $category = Category::query()->create(['name' => 'Phones']);
    $product = Product::query()->create([
        'product_name' => 'Samsung A05',
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'main_unit_name' => 'Pices',
        'sale_price' => 15000,
        'purchase_cost' => 12000,
        'has_imei' => true,
    ]);

    config(['app.env' => 'local']);

    Livewire::test(AddPurchase::class)
        ->call('appendProductLine', $product->id)
        ->assertSee('Enter, comma, or paste to add')
        ->assertSet('lines.0.product_name', 'Samsung A05')
        ->assertSet('lines.0.has_imei', true);
});
