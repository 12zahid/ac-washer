<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'ac_company_id'  => $this->ac_company_id,
            'ac_type'        => $this->ac_type,
            'tonnage'        => $this->tonnage,
            'quantity'       => $this->quantity,
            'unit_price'     => $this->unit_price,
            'line_total'     => $this->line_total,
        ];
    }
}
