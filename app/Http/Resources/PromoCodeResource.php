<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PromoCodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'code'           => $this->code,
            'discount_type'  => $this->discount_type,
            'discount_value' => $this->discount_value,
            'max_usage'      => $this->max_usage,
            'used_count'     => $this->used_count,
            'expires_at'     => $this->expires_at?->toISOString(),
            'is_active'      => $this->is_active,
        ];
    }
}
