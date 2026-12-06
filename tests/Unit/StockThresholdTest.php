<?php

use App\Support\StockStatus;

test('the low-stock threshold is rounded down to a whole number', function (int $reference, float $percent, float $expected) {
    expect(StockStatus::threshold($reference, 1, $percent))->toBe($expected);
})->with([
    'even reference at 50%' => [1000, 50.0, 500.0],
    'odd reference at 50% (325.5)' => [651, 50.0, 325.0],
    'small odd reference at 50% (7.5)' => [15, 50.0, 7.0],
    '25% of 15 (3.75)' => [15, 25.0, 3.0],
    '25% of 10 (2.5)' => [10, 25.0, 2.0],
    '33.33% of 7 (2.3331)' => [7, 33.33, 2.0],
    '33.33% of 100 (33.33)' => [100, 33.33, 33.0],
    '12.5% of 100 (12.5)' => [100, 12.5, 12.0],
    '10% of 25 (2.5)' => [25, 10.0, 2.0],
    '20% of 7 (1.4)' => [7, 20.0, 1.0],
    '10% of 3 (0.3)' => [3, 10.0, 0.0],
    '100% of 200' => [200, 100.0, 200.0],
]);

test('an item without a reference stock keeps using its minimum stock as the threshold', function () {
    expect(StockStatus::threshold(null, 5))->toBe(5.0)
        ->and(StockStatus::threshold(0, 0))->toBe(1.0);
});

test('rounding the threshold down never changes which items are Low or In Stock', function () {
    foreach ([1, 2, 7, 15, 20, 29, 60, 651] as $reference) {
        foreach ([10.0, 12.5, 25.0, 33.33, 50.0, 75.0, 100.0] as $percent) {
            $threshold = StockStatus::threshold($reference, 1, $percent);
            $stocks = array_unique(array_filter(
                array_merge(range(1, 30), [(int) $threshold - 1, (int) $threshold, (int) $threshold + 1, (int) $threshold + 2, $reference, $reference + 1]),
                fn (int $stock) => $stock >= 1,
            ));

            foreach ($stocks as $stock) {
                $isLow = StockStatus::classify($stock, $reference, 1, $percent) === StockStatus::LOW;

                // The status agrees with the whole-number threshold that is shown to the user...
                expect($isLow)->toBe($stock <= $threshold)
                    // ...and with the exact percentage, so no item changes status.
                    ->and($isLow)->toBe($stock * 100 <= $reference * $percent);
            }
        }
    }
});

test('zero stock is always Out of Stock', function () {
    expect(StockStatus::classify(0, 651, 1, 50.0))->toBe(StockStatus::OUT)
        ->and(StockStatus::classify(325, 651, 1, 50.0))->toBe(StockStatus::LOW)
        ->and(StockStatus::classify(326, 651, 1, 50.0))->toBe(StockStatus::IN);
});
