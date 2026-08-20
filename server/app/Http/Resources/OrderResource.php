<?php

namespace App\Http\Resources;

use App\Domain\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Backed enums serialize to their ->value ('placed') here, so
            // clients see the string, never the PHP enum's case name.
            'status' => $this->status,
            'customer_email' => $this->customer_email,
            'created_at' => $this->created_at,
            'lines' => OrderLineResource::collection($this->whenLoaded('lines')),
        ];
    }
}
