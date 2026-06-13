<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankWebhookLog extends Model
{
    protected $fillable = [
        'provider',
        'bank_transaction_id',
        'transaction_code',
        'amount',
        'status',
        'payload',
        'message',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
