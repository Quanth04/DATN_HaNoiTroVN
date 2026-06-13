<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tenant extends Model
{
    protected $fillable = [
        'user_id',
        'owner_id',
        'full_name',
        'phone',
        'email',
        'occupation',
        'hometown',
        'identity_number',
        'identity_issued_date',
        'identity_issued_place',
        'identity_front_image',
        'identity_back_image',
        'date_of_birth',
        'gender',
        'address',
        'permanent_address',
        'temporary_address',
        'temporary_residence_registered',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',
        'note',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'identity_issued_date' => 'date',
        'temporary_residence_registered' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contracts(): BelongsToMany
    {
        return $this->belongsToMany(Contract::class, 'contract_tenants')
            ->withPivot('role', 'confirmation_status', 'confirmed_at', 'rejected_at')
            ->withTimestamps();
    }

    public function activeContracts(): BelongsToMany
    {
        return $this->contracts()->where('contracts.status', 'active');
    }
}
