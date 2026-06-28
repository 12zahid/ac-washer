<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'order_id'    => $this->order_id,
            'rating'      => $this->rating,
            'comment'     => $this->comment,
            'customer'    => new UserResource($this->whenLoaded('customer')),
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
