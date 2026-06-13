<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RentalUnit extends Model
{
    protected $fillable = [
        'user_id',
        'property_id',
        'room_code',
        'name',
        'type',
        'floor',
        'area',
        'max_occupants',
        'base_price',
        'deposit_amount',
        'electricity_price',
        'current_electricity_index',
        'water_price',
        'current_water_index',
        'service_price',
        'status',
        'note',
    ];

    protected $casts = [
        'area' => 'decimal:2',
        'current_electricity_index' => 'decimal:2',
        'current_water_index' => 'decimal:2',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(RentalProperty::class, 'property_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', 'active')->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
