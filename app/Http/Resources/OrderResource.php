<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'status'     => $this->status,
            'total'      => $this->total,
            'created_at' => $this->created_at,
            'user'       => new UserResource($this->whenLoaded('user')),
            'vendor'     => new VendorResource($this->whenLoaded('vendor')),
            'items'      => OrderItemResource::collection($this->whenLoaded('items')),
            'payment'    => new PaymentResource($this->whenLoaded('payment')),
        ];
    }
}
