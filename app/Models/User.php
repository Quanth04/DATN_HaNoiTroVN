<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\Relations\HasMany;
class User extends Authenticatable
{

    use HasFactory, Notifiable, HasRoles, LogsActivity;


    protected $fillable = [
        'name',
        'slug',
        'phone',
        'status',
        'email',
        'password',
        'referred_by',
        'balance',
        'push_credits',
        'hot_ad_credits',
        'has_deposited',

    ];
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('user')
            ->logOnly([
                'name',
                'email',
                'phone',
                'status',
                'balance',
                'push_credits',
                'hot_ad_credits',
                'has_deposited',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected function casts(): array
    {

        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id', 'id');
    }

    public function userMemberships(): HasMany
    {
        return $this->hasMany(UserMembership::class, 'user_id', 'id');
    }

    public function advertisingPackages(): HasMany
    {
        return $this->hasMany(UserAdvertisingPackage::class, 'user_id', 'id');
    }


    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }
    public function savedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'saved_posts')
            ->withTimestamps();
    }
    public function postReports(): HasMany
    {
        return $this->hasMany(PostReport::class, 'reporter_id', 'id');
    }

    public function rentalProperties(): HasMany
    {
        return $this->hasMany(RentalProperty::class, 'user_id', 'id');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_id', 'id');
    }

    public function rentalContracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'owner_id', 'id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'owner_id', 'id');
    }

    public function handledPostReports(): HasMany
    {
        return $this->hasMany(PostReport::class, 'handled_by', 'id');
    }
}
