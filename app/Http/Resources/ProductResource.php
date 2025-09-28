<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
{
    return [
        'id'          => $this->id,
        'name'        => $this->name,
        'description' => $this->description,
        'price'       => (float) $this->price,
        'stock'       => (int) $this->stock,
        'image_url'   => $this->image_url,
        'created_at'  => $this->created_at?->toISOString(),
        'updated_at'  => $this->updated_at?->toISOString(),
    ];
}
}
