<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalProperty extends Model
{
    protected $table = 'properties';

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'room_count',
        'area',
        'address',
        'province',
        'district',
        'ward',
        'street_address',
        'description',
        'house_rules',
        'image',
        'status',
    ];

    protected $casts = [
        'area' => 'decimal:2',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rentalUnits(): HasMany
    {
        return $this->hasMany(RentalUnit::class, 'property_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class, 'property_id');
    }

    public function coverImage()
    {
        return $this->hasOne(PropertyImage::class, 'property_id')->where('is_cover', true)->oldestOfMany();
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'property_id');
    }

    public function activeContracts(): HasMany
    {
        return $this->contracts()->where('status', 'active');
    }
}
