<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvertisingPackage extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'duration_days',
        'price',
        'original_price',
        'hot_slots',
        'push_credits',
        'priority',
        'color',
        'badge',
        'description',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    public function userPackages(): HasMany
    {
        return $this->hasMany(UserAdvertisingPackage::class);
    }
}
