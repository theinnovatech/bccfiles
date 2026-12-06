<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\ObimsNotification;
use App\Models\StorageLocation;
use App\Models\Unit;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\StockStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Threshold Admin', 'email' => 'threshold-admin@test.local', 'password' => 'password',
        'role' => UserRole::Admin, 'is_active' => true,
    ]);
    $this->category = Category::create(['name' => 'Office', 'is_active' => true]);
    $this->unit = Unit::create(['name' => 'Pieces', 'abbreviation' => 'pcs']);
    $this->location = StorageLocation::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
});

function thresholdItem(int $reference, int $stock = 0, ?float $percent = null): Item
{
    return Item::create([
        'item_name' => 'Bond Paper', 'category_id' => test()->category->id, 'unit_id' => test()->unit->id,
        'location_id' => test()->location->id, 'minimum_stock' => 1, 'reference_stock' => $reference,
        'low_stock_percent' => $percent, 'current_stock' => $stock, 'status' => 'active',
        'item_number' => 'ITEM-'.uniqid(),
    ]);
}

test('an odd reference rounds the threshold down: 326 is In Stock and 325 is Low Stock', function () {
    $low = thresholdItem(651, 325);
    $in = thresholdItem(651, 326);

    expect($low->low_stock_threshold)->toBe(325.0)
        ->and($low->fresh()->stock_status)->toBe(StockStatus::LOW)
        ->and($in->fresh()->stock_status)->toBe(StockStatus::IN)
        // The SQL filter behind lists, dashboards and exports agrees with the PHP rule.
        ->and(Item::query()->withStockStatus(StockStatus::LOW)->pluck('id')->all())->toBe([$low->id])
        ->and(Item::query()->withStockStatus(StockStatus::IN)->pluck('id')->all())->toBe([$in->id]);
});

test('a fractional percentage also rounds down: 7 x 33.33% is 2.33, so the threshold is 2', function () {
    $low = thresholdItem(7, 2, 33.33);
    $in = thresholdItem(7, 3, 33.33);

    expect($low->low_stock_threshold)->toBe(2.0)
        ->and($low->fresh()->stock_status)->toBe(StockStatus::LOW)
        ->and($in->fresh()->stock_status)->toBe(StockStatus::IN)
        ->and(Item::query()->withStockStatus(StockStatus::LOW)->pluck('id')->all())->toBe([$low->id])
        ->and(Item::query()->withStockStatus(StockStatus::IN)->pluck('id')->all())->toBe([$in->id]);
});

test('the low stock alert says when the threshold was rounded down', function () {
    $inventory = app(InventoryService::class);
    $item = thresholdItem(651);
    $inventory->receiveStock($item, 651, $this->admin, 'test receipt');

    $inventory->issueStock($item->fresh(), 325, $this->admin, 'test'); // 326 left: In Stock
    expect(ObimsNotification::query()->where('type', 'low_stock')->count())->toBe(0);

    $inventory->issueStock($item->fresh(), 1, $this->admin, 'test'); // 325 left: Low Stock
    $alert = ObimsNotification::query()->where('type', 'low_stock')->first();

    expect($alert)->not->toBeNull()
        ->and(ObimsNotification::query()->where('type', 'low_stock')->count())->toBe(1)
        ->and($alert->message)->toContain('reference 651 × 50% = 325.5, rounded down to threshold 325');
});

test('the alert wording is unchanged when the threshold is already a whole number', function () {
    $inventory = app(InventoryService::class);
    $item = thresholdItem(1000);
    $inventory->receiveStock($item, 1000, $this->admin, 'test receipt');
    $inventory->issueStock($item->fresh(), 500, $this->admin, 'test'); // 500 left: Low Stock

    expect(ObimsNotification::query()->where('type', 'low_stock')->first()->message)
        ->toContain('reference 1,000 × 50% = threshold 500');
});
