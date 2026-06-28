<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PricingRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'state_id'    => $this->state_id,
            'district_id' => $this->district_id,
            'ac_type'     => $this->ac_type,
            'tonnage'     => $this->tonnage,
            'unit_price'  => $this->unit_price,
        ];
    }
}
