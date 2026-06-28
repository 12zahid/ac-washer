<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'status'           => $this->status,
            'payment_method'   => $this->payment_method,
            'payment_status'   => $this->payment_status,
            'subtotal'         => $this->subtotal,
            'discount_amount'  => $this->discount_amount,
            'total_amount'     => $this->total_amount,
            'scheduled_at'     => $this->scheduled_at?->toISOString(),
            'no_provider_found'=> $this->no_provider_found,
            'notes'            => $this->notes,
            'address_snapshot' => $this->address_snapshot,
            'district_id'      => $this->district_id,
            'customer'         => new UserResource($this->whenLoaded('customer')),
            'provider'         => new UserResource($this->whenLoaded('provider')),
            'items'            => OrderItemResource::collection($this->whenLoaded('items')),
            'status_history'   => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'created_at'       => $this->created_at?->toISOString(),
        ];
    }
}
