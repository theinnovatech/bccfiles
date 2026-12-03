<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IssuanceDetail extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'issuance_id',
        'item_id',
        'equipment_id',
        'barcode',
        'property_number',
        'inventory_number',
        'date_acquired',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'date_acquired' => 'date',
        ];
    }

    public function issuance(): BelongsTo
    {
        return $this->belongsTo(Issuance::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ItemReturn::class);
    }

    public function serialNumbers(): HasMany
    {
        return $this->hasMany(EquipmentSerialNumber::class);
    }
}
