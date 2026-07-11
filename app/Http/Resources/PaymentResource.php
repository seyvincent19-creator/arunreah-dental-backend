<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'payment_method' => $this->payment_method,
            'payment_date' => $this->payment_date?->format('Y-m-d'),
            'reference_no' => $this->reference_no,
            'note' => $this->note,
            'received_by' => $this->whenLoaded('receivedBy', fn () => $this->receivedBy?->name),
            'created_at' => $this->created_at,
        ];
    }
}
