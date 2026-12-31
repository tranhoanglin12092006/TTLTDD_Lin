<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'size' => $this->size ?? 'M',
            'sugar_level' => $this->sugar_level ?? '100%',
            'ice_level' => $this->ice_level ?? '100%',
            'toppings' => $this->toppings ?? [],
            'note' => $this->note,
            'total' => round((float) $this->price * (int) $this->quantity, 2),
            'product' => new ProductResource($this->whenLoaded('product')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
