<?php

namespace App\Domain\Orders\Exceptions;

use App\Domain\Orders\Models\Widget;
use RuntimeException;

/**
 * Thrown by PlaceOrder when one or more requested widgets cannot cover the
 * requested quantity. Carries structured data about every shortage — not
 * just the first — so the HTTP layer can render a 422 the customer can
 * actually act on ("Rare Gizmo: requested 3, available 2"), and a retry
 * fixes all the problems at once instead of discovering them one by one.
 */
class InsufficientStock extends RuntimeException
{
    /**
     * @param  list<array{widget_id: int, name: string, sku: string, requested: int, available: int}>  $shortages
     */
    private function __construct(
        private readonly array $shortages,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * @param  list<array{widget: Widget, requested: int}>  $failures
     */
    public static function for(array $failures): self
    {
        $shortages = array_map(fn (array $failure): array => [
            'widget_id' => $failure['widget']->id,
            'name' => $failure['widget']->name,
            'sku' => $failure['widget']->sku,
            'requested' => $failure['requested'],
            'available' => $failure['widget']->stock,
        ], $failures);

        $summary = implode('; ', array_map(
            fn (array $shortage): string => sprintf(
                '%s (%s): requested %d, available %d',
                $shortage['name'],
                $shortage['sku'],
                $shortage['requested'],
                $shortage['available'],
            ),
            $shortages,
        ));

        return new self($shortages, "Insufficient stock: {$summary}");
    }

    /**
     * @return list<array{widget_id: int, name: string, sku: string, requested: int, available: int}>
     */
    public function shortages(): array
    {
        return $this->shortages;
    }
}
