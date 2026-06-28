<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kyc_status',
        'kyc_rejection_reason',
        'govt_id_url',
        'photo_url',
        'is_online',
        'average_rating',
        'total_reviews',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'average_rating' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function serviceDistricts()
    {
        return $this->hasMany(ProviderServiceDistrict::class, 'provider_id', 'user_id');
    }
}
