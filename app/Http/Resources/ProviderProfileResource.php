<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'kyc_status'      => $this->kyc_status,
            'is_online'       => $this->is_online,
            'average_rating'  => $this->average_rating,
            'total_reviews'   => $this->total_reviews,
            'govt_id_url'     => $this->govt_id_url,
            'photo_url'       => $this->photo_url,
        ];
    }
}
