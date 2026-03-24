<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $groupedItems = collect($this->whenLoaded('items'))->groupBy(function ($item) {
            return $item->product->vendor->name;
        })->map(function ($items) {
            return CartItemResource::collection($items);
        });

        return [
            'id'               => $this->id,
            'items_by_vendor'  => $groupedItems,
        ];
    }
}
