<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderServiceDistrict extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['provider_id', 'district_id'];

    public function district()
    {
        return $this->belongsTo(District::class);
    }
}
