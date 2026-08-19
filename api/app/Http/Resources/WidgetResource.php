<?php

namespace App\Http\Resources;

use App\Domain\Orders\Models\Widget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resources are the API's contract layer: the ONLY place that decides
 * which model attributes leave the building. Returning models directly
 * couples the JSON shape to the schema — every migration becomes a
 * breaking API change nobody reviewed.
 *
 * @mixin Widget
 */
class WidgetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'price_cents' => $this->price_cents,
            'stock' => $this->stock,
        ];
    }
}
