<?php

use App\Services\StockInTextConverter;

test('normalizes sub units that exceed conversion factor into main units', function () {
    $converter = new StockInTextConverter;

    expect($converter->fromMainAndSubQuantities(
        mainQuantity: 2,
        subQuantity: 14,
        piecesPerMainUnit: 12,
        mainUnitName: 'Dozon',
        subUnitName: 'Pices',
    ))->toBe('3 Dozon 2 Pices');
});

test('formats sub unit total without remainder', function () {
    $converter = new StockInTextConverter;

    expect($converter->fromSubUnitTotal(
        totalInSubUnits: 24,
        piecesPerMainUnit: 12,
        mainUnitName: 'Dozon',
        subUnitName: 'Pices',
    ))->toBe('2 Dozon');
});

test('formats main unit only stock', function () {
    $converter = new StockInTextConverter;

    expect($converter->fromMainUnitOnly(5, 'kg'))->toBe('5 kg');
});

test('formats available stock total into normalized text', function () {
    $converter = new StockInTextConverter;

    expect($converter->fromAvailableStock(
        availableStock: 38,
        mainUnitName: 'Dozon',
        subUnitName: 'Pices',
        relatedByValue: 12,
    ))->toBe('3 Dozon 2 Pices')
        ->and($converter->fromAvailableStock(
            availableStock: 5,
            mainUnitName: 'kg',
            subUnitName: null,
            relatedByValue: null,
        ))->toBe('5 kg');
});
