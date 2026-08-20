<?php

namespace App\Http\Resources;

use App\Domain\Orders\Models\OrderLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderLine
 */
class OrderLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'widget_id' => $this->widget_id,
            'quantity' => $this->quantity,
            'unit_price_cents' => $this->unit_price_cents,
            // whenLoaded = the key is absent unless the relation was eager
            // loaded. This is what makes ?include=lines.widget opt-in AND
            // what prevents the resource from lazy-loading an N+1 by
            // accident: touch an unloaded relation here and it vanishes
            // instead of querying.
            'widget' => WidgetResource::make($this->whenLoaded('widget')),
        ];
    }
}
