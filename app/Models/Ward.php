<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ward extends Model
{
    protected $table = 'wards';
    protected $fillable = [
        'district_id',
        'name',
        'slug',
        'code',
        'type',
        'lat',
        'lng',
        'zoom'
    ];

    //hasMany
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'ward_id', 'id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }

    public function getProvinceAttribute()
    {
        return $this->district?->province;
    }
}
