<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'food_id' => $this->food_id,
            'food_name' => $this->food_name,
            'food' => new FoodResource($this->whenLoaded('food')),
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'subtotal' => number_format($this->quantity * $this->unit_price, 2, '.', ''),
        ];
    }
}
