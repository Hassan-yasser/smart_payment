<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'destination_address' => $this->destination_address,
            'weight' => $this->weight,
            'cost' => $this->cost,
            'status' => $this->status,
            'tracking_number' => $this->tracking_number,
            'estimated_delivery_date' => $this->estimated_delivery_date,
            'created_at' => $this->created_at,
        ];
    }
}
