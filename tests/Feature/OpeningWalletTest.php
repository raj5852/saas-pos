<?php

use App\Models\Customer;
use App\Models\Supplier;
use InvalidArgumentException;

test('a customer wallet stores money in minus money out', function () {
    expect(Customer::walletBalance(1500, 200))->toBe(1300.0);
});

test('a customer wallet shows due when the balance is positive', function () {
    $customer = new Customer([
        'wallet_balance' => 1300,
    ]);

    expect($customer->openingWalletLabel())->toBe('বাকি 1,300.00 BDT')
        ->and($customer->openingWalletColor())->toBe('danger');
});

test('a customer wallet shows advance when the balance is negative', function () {
    $customer = new Customer([
        'wallet_balance' => -250,
    ]);

    expect($customer->openingWalletLabel())->toBe('অগ্রিম 250.00 BDT')
        ->and($customer->openingWalletColor())->toBe('success');
});

test('a customer wallet is blank when the balance is zero', function () {
    $customer = new Customer([
        'wallet_balance' => 0,
    ]);

    expect($customer->openingWalletLabel())->toBe('—')
        ->and($customer->openingWalletColor())->toBe('gray');
});

test('a supplier wallet stores money in minus money out', function () {
    expect(Supplier::walletBalance(250, 1000))->toBe(-750.0);
});

test('a supplier wallet shows due when the shop owes the supplier', function () {
    $supplier = new Supplier([
        'wallet_balance' => -750,
    ]);

    expect($supplier->openingWalletLabel())->toBe('বাকি 750.00 BDT')
        ->and($supplier->openingWalletColor())->toBe('danger');
});

test('a wallet payment form uses received for money in and pay for money out', function () {
    $customer = new Customer(['wallet_balance' => 1300]);
    $supplier = new Supplier(['wallet_balance' => -750]);

    expect($customer->walletPaymentForm())->toBe([
        'payment_type' => 'received',
        'amount' => 0.0,
    ])->and($supplier->walletPaymentForm())->toBe([
        'payment_type' => 'pay',
        'amount' => 0.0,
    ])->and(Customer::walletBalanceFromPayment('received', 1000))->toBe(1000.0)
        ->and(Supplier::walletBalanceFromPayment('pay', 1000))->toBe(-1000.0);
});

test('cash received lowers what is owed to the shop and cash paid lowers what the shop owes', function () {
    $customerDue = new Customer(['wallet_balance' => 50]);
    $customerAdvance = new Customer(['wallet_balance' => -1000]);
    $supplierDue = new Supplier(['wallet_balance' => -1000]);
    $supplierAdvance = new Supplier(['wallet_balance' => 1000]);

    expect($customerDue->applyWalletPayment('received', 5))->toBe(45.0)
        ->and($customerDue->applyWalletPayment('pay', 5))->toBe(55.0)
        ->and($customerDue->applyWalletPayment('received', 60))->toBe(-10.0)
        ->and($customerAdvance->applyWalletPayment('pay', 200))->toBe(-800.0)
        ->and($customerAdvance->applyWalletPayment('received', 200))->toBe(-1200.0)
        ->and($supplierDue->applyWalletPayment('pay', 200))->toBe(-800.0)
        ->and($supplierAdvance->applyWalletPayment('received', 200))->toBe(800.0)
        ->and($supplierAdvance->applyWalletPayment('pay', 200))->toBe(1200.0);
});

test('an unknown wallet payment type is rejected', function () {
    Customer::walletBalanceFromPayment('refund', 10);
})->throws(InvalidArgumentException::class);

test('a supplier wallet shows advance when the supplier owes the shop', function () {
    $supplier = new Supplier([
        'wallet_balance' => 300,
    ]);

    expect($supplier->openingWalletLabel())->toBe('অগ্রিম 300.00 BDT')
        ->and($supplier->openingWalletColor())->toBe('success');
});
