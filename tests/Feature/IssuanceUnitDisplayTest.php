<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\Setting;
use App\Models\StorageLocation;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Setting::setValue('department_user_pages', json_encode(['dashboard', 'items', 'issuance', 'scan-issue']), 'permissions');

    // Until an administrator exists every request is answered with 409 (first-time setup).
    User::create([
        'name' => 'Unit Admin', 'email' => 'unit-admin@test.local', 'password' => 'password',
        'role' => UserRole::Admin, 'is_active' => true,
    ]);

    $this->staff = User::create([
        'name' => 'Supply Staff', 'email' => 'unit-staff@test.local', 'password' => 'password',
        'role' => UserRole::DepartmentUser, 'is_active' => true,
    ]);
    $this->category = Category::create(['name' => 'Office', 'is_active' => true]);
    $this->location = StorageLocation::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
    $this->ream = Unit::create(['name' => 'Ream', 'abbreviation' => 'rm']);

    $this->item = Item::create([
        'item_name' => 'Bond Paper', 'barcode' => 'ITM-9001', 'category_id' => $this->category->id,
        'unit_id' => $this->ream->id, 'location_id' => $this->location->id, 'minimum_stock' => 1,
        'reference_stock' => 100, 'current_stock' => 40, 'status' => 'active', 'item_number' => 'ITEM-'.uniqid(),
    ]);
});

test('scan to issue returns the unit recorded when the item was registered', function () {
    $this->actingAs($this->staff)->getJson('/scan-issue/lookup?code=ITM-9001')
        ->assertOk()
        ->assertJsonPath('item.unit', 'rm');
});

test('the item list gives the issuance form the unit of every item', function () {
    $response = $this->actingAs($this->staff)->getJson('/items/list?all=1')->assertOk()->json();
    $row = collect($response['data'] ?? $response)->firstWhere('id', $this->item->id);

    expect($row['unit']['abbreviation'])->toBe('rm')
        ->and($row['unit']['name'])->toBe('Ream');
});
