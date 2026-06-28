<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_blocked',
        'fcm_token',
        'social_provider',
        'social_id',
        'profile_photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
        ];
    }

    public function providerProfile()
    {
        return $this->hasOne(ProviderProfile::class);
    }

    public function customerAddresses()
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function providerServiceDistricts()
    {
        return $this->hasMany(ProviderServiceDistrict::class, 'provider_id');
    }

    public function providerWallet()
    {
        return $this->hasOne(ProviderWallet::class, 'provider_id');
    }

    public function appNotifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function ordersAsCustomer()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function ordersAsProvider()
    {
        return $this->hasMany(Order::class, 'provider_id');
    }
}
