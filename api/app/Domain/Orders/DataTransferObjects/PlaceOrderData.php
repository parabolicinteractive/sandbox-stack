<?php

namespace App\Domain\Orders\DataTransferObjects;

/**
 * Everything PlaceOrder needs to decide, and nothing else.
 *
 * Why a DTO instead of passing the request array through? Two reasons:
 * the action's contract becomes typed and self-documenting (Larastan can
 * check every caller), and the Domain layer never learns that HTTP exists —
 * a console command or a queued import can build this same object.
 *
 * `readonly` makes it a value: once constructed it cannot drift, so the
 * action can trust it without defensive copying.
 */
final readonly class PlaceOrderData
{
    /**
     * @param  list<OrderLineData>  $lines
     */
    public function __construct(
        public string $customerEmail,
        public array $lines,
    ) {}
}
