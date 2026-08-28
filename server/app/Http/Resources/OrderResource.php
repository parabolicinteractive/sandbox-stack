<?php

namespace App\Http\Resources;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderLine;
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
            // Derived, not stored: the id already is the identity, and a
            // second persisted column would be a second thing to keep true.
            'reference' => sprintf('ORD-%04d', $this->id),
            // Backed enums serialize to their ->value ('placed') here, so
            // clients see the string, never the PHP enum's case name.
            'status' => $this->status,
            'customer_email' => $this->customer_email,
            'total' => $this->totalAsDecimalString(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'lines' => OrderLineResource::collection($this->whenLoaded('lines')),
        ];
    }

    /**
     * The order total, as the decimal string the SPA renders.
     *
     * Prefers total_cents, which the listing endpoints add with one SUM in the
     * page query. Falls back to summing lines only when they are already
     * loaded, and to zero otherwise. It never touches $this->lines directly,
     * because that would lazy-load per row and reintroduce the N+1 that
     * exercise 04 exists to argue about.
     */
    private function totalAsDecimalString(): string
    {
        // withSum adds this at runtime, so it is not a declared property.
        $cents = $this->resource->getAttribute('total_cents');

        if ($cents === null && $this->resource->relationLoaded('lines')) {
            $cents = $this->resource->lines->sum(
                static fn (OrderLine $line): int => $line->quantity * $line->unit_price_cents,
            );
        }

        return number_format((int) $cents / 100, 2, '.', '');
    }
}
