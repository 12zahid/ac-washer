<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'phone'         => $this->phone,
            'email'         => $this->email,
            'role'          => $this->role,
            'is_blocked'    => $this->is_blocked,
            'profile_photo' => $this->profile_photo,
            'provider_profile' => new ProviderProfileResource($this->whenLoaded('providerProfile')),
            'created_at'    => $this->created_at?->toISOString(),
        ];
    }
}
