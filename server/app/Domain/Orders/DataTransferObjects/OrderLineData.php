<?php

namespace App\Domain\Orders\DataTransferObjects;

/**
 * One requested line: which widget, how many. No price — the customer does
 * not get to name a price; PlaceOrder snapshots it from the widget.
 */
final readonly class OrderLineData
{
    public function __construct(
        public int $widgetId,
        public int $quantity,
    ) {}
}
