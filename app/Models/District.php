<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    use HasFactory;

    protected $fillable = ['state_id', 'name', 'boundary'];

    protected function casts(): array
    {
        return [
            'boundary' => 'array',
        ];
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function customerAddresses()
    {
        return $this->hasMany(CustomerAddress::class);
    }
}
