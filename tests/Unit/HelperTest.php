<?php

use Illuminate\Support\Str;

test('get uuid appends the current timestamp to a uuid', function () {
    $before = time();
    $uuid = get_uuid();
    $after = time();

    $timestamp = (int) substr($uuid, 36);

    expect(Str::isUuid(substr($uuid, 0, 36)))->toBeTrue()
        ->and($timestamp)->toBeGreaterThanOrEqual($before)
        ->and($timestamp)->toBeLessThanOrEqual($after);
});

test('money formats a taka amount', function () {
    expect(money(1000))->toBe('৳1,000.00')
        ->and(money(5.5))->toBe('৳5.50');
});

test('money hides a zero amount', function () {
    expect(money(0))->toBe('—');
});

test('money hides a minus sign', function () {
    expect(money(-500))->toBe('৳500.00');
});
