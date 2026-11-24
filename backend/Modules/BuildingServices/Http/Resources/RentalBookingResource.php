<?php

namespace Modules\BuildingServices\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RentalBookingResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'equipment_id' => $this->equipment_id,
            'equipment' => $this->whenLoaded('equipment', fn () => [
                'id' => $this->equipment->id,
                'name' => $this->equipment->name,
                'category' => $this->equipment->category,
                'price_per_day' => $this->equipment->price_per_day,
                'deposit' => $this->equipment->deposit,
                'image_url' => $this->equipment->image_url,
            ]),
            'user_id' => $this->user_id,
            'rental_start_date' => $this->rental_start_date,
            'rental_end_date' => $this->rental_end_date,
            'quantity' => $this->quantity,
            'unit_price_per_day' => $this->unit_price_per_day,
            'deposit_per_unit' => $this->deposit_per_unit,
            'total_price' => $this->total_price,
            'currency' => $this->currency,
            'status' => $this->status,
            'idempotency_key' => $this->idempotency_key,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
