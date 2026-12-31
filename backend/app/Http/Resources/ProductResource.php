<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'size_up_price' => $this->size_up_price ?? 6000,
            'is_customizable' => $this->is_customizable ?? true,
            'is_best_seller' => $this->is_best_seller ?? false,
            'is_new' => (bool) ($this->is_new ?? false),
            'allow_hot' => (bool) ($this->allow_hot ?? true),
            'allow_cold' => (bool) ($this->allow_cold ?? true),
            'max_toppings' => $this->max_toppings ?? 5,
            'option_config' => $this->option_config ?? null,
            'stock' => $this->stock,
            'description' => $this->description,
            'image' => $this->image,
            'images' => $this->images ?? [],
            'image_url' => $this->image_url,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'sizes' => $this->whenLoaded('sizes'),
            'allowed_toppings' => $this->whenLoaded('allowedToppings'),
            'branch_stocks' => $this->whenLoaded('branchStocks'),
        ];
    }
}
