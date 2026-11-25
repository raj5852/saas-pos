<?php

use App\Models\Unit;

test('formats a subunit conversion preview', function () {
    expect(Unit::formatSubunitPreview('dozen', 'pieces', '*', 12))
        ->toBe('1 dozen = 1 pieces * 12');
});

test('does not format a preview when a subunit field is missing', function () {
    expect(Unit::formatSubunitPreview('dozen', 'pieces', '*', null))->toBeNull();
});

test('formats a subunit result from a unit record', function () {
    $pieces = new Unit(['unit_name' => 'pieces']);
    $dozen = new Unit([
        'unit_name' => 'dozen',
        'operator' => '*',
        'related_by_value' => 12,
    ]);
    $dozen->setRelation('relatedUnit', $pieces);

    expect($dozen->subunitResult())->toBe('1 dozen = 1 pieces * 12');
});
