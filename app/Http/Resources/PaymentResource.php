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
            'shipment_id' => $this->shipment_id,
            'method' => $this->method,
            'amount' => $this->amount,
            'discount_percentage' => $this->discount_percentage,
            'final_amount' => $this->final_amount,
            'refund_amount' => $this->refund_amount,
            'status' => $this->status,
            'refund_status' => $this->refund_status,
            'gateway_status' => $this->gateway_status,
            'reference' => $this->reference,
            'refund_reference' => $this->refund_reference,
            'invoice_number' => $this->invoice_number,
            'description' => $this->description,
            'refund_reason' => $this->refund_reason,
            'paid_at' => $this->paid_at,
            'refund_requested_at' => $this->refund_requested_at,
            'refund_reviewed_at' => $this->refund_reviewed_at,
            'refunded_at' => $this->refunded_at,
            'created_at' => $this->created_at,
        ];
    }
}
