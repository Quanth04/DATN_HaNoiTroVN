<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'owner_id',
        'contract_id',
        'rental_unit_id',
        'invoice_code',
        'month',
        'year',
        'room_amount',
        'electricity_old_index',
        'electricity_new_index',
        'electricity_amount',
        'water_old_index',
        'water_new_index',
        'water_amount',
        'service_amount',
        'internet_amount',
        'garbage_amount',
        'parking_amount',
        'other_amount',
        'discount_amount',
        'total_amount',
        'debt_amount',
        'paid_amount',
        'status',
        'due_date',
        'paid_at',
        'payment_note',
        'note',
    ];

    protected $casts = [
        'electricity_old_index' => 'decimal:2',
        'electricity_new_index' => 'decimal:2',
        'water_old_index' => 'decimal:2',
        'water_new_index' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function rentalUnit(): BelongsTo
    {
        return $this->belongsTo(RentalUnit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
