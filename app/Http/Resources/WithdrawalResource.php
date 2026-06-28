<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'amount'               => $this->amount,
            'status'               => $this->status,
            'bank_account_name'    => $this->bank_account_name,
            'bank_account_number'  => $this->bank_account_number,
            'bank_ifsc'            => $this->bank_ifsc,
            'admin_note'           => $this->admin_note,
            'processed_at'         => $this->processed_at?->toISOString(),
            'created_at'           => $this->created_at?->toISOString(),
        ];
    }
}
