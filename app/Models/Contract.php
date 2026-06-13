<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    protected $fillable = [
        'owner_id',
        'property_id',
        'rental_unit_id',
        'contract_code',
        'start_date',
        'end_date',
        'signed_at',
        'confirmed_at',
        'confirmed_by',
        'locked_at',
        'cancelled_at',
        'cancel_reason',
        'reject_reason',
        'official_pdf_path',
        'rent_price',
        'deposit_amount',
        'bed_count',
        'payment_cycle',
        'payment_due_day',
        'utilities_included',
        'electricity_price',
        'electricity_start_index',
        'electricity_billing_type',
        'electricity_meter_image',
        'water_price',
        'water_start_index',
        'water_billing_type',
        'water_meter_image',
        'internet_amount',
        'garbage_amount',
        'parking_amount',
        'other_service_amount',
        'status',
        'liquidated_at',
        'liquidation_note',
        'note',
        'terms',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'locked_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'liquidated_at' => 'datetime',
        'utilities_included' => 'boolean',
        'electricity_start_index' => 'decimal:2',
        'water_start_index' => 'decimal:2',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(RentalProperty::class, 'property_id');
    }

    public function rentalUnit(): BelongsTo
    {
        return $this->belongsTo(RentalUnit::class);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'contract_tenants')
            ->withPivot('role', 'confirmation_status', 'confirmed_at', 'rejected_at')
            ->withTimestamps();
    }

    public function representative()
    {
        return $this->tenants()->wherePivot('role', 'representative')->first();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(ContractRenewal::class);
    }

    public function latestRenewal()
    {
        return $this->hasOne(ContractRenewal::class)->latestOfMany();
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ContractFile::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ContractStatusLog::class);
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['active', 'ended', 'liquidated'], true) || $this->locked_at !== null;
    }
}
