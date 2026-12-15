<?php

use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);

test('get uuid appends the current timestamp to a uuid', function () {
    $before = time();
    $uuid = get_uuid();
    $after = time();

    $timestamp = (int) substr($uuid, 36);

    expect(Str::isUuid(substr($uuid, 0, 36)))->toBeTrue()
        ->and($timestamp)->toBeGreaterThanOrEqual($before)
        ->and($timestamp)->toBeLessThanOrEqual($after);
});

test('money formats an amount with the currency name', function () {
    expect(money(1000))->toBe('1,000.00 BDT')
        ->and(money(5.5))->toBe('5.50 BDT');
});

test('money hides a zero amount', function () {
    expect(money(0))->toBe('—');
});

test('money hides a minus sign', function () {
    expect(money(-500))->toBe('500.00 BDT');
});

test('signed money keeps a minus sign on negative amounts', function () {
    expect(signedMoney(-500))->toBe('-500.00 BDT')
        ->and(signedMoney(500))->toBe('500.00 BDT')
        ->and(signedMoney(0))->toBe('—');
});
