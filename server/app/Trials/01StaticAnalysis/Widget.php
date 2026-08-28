<?php

declare(strict_types=1);

namespace App\Trials\StaticAnalysis01;

/**
 * A deliberately tiny stand-in for a catalog record. The trials
 * are self-contained on purpose: they never import the real Domain models,
 * so deleting app/Trials wholesale (the plan, once the team has run the
 * exercises) leaves no dangling references anywhere.
 *
 * Nothing to FIX in this file — both of exercise 01's PHP bugs live in
 * StockReport.php, marked with FIX comments.
 */
final class Widget
{
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly int $unitPriceCents,
        public readonly int $onHand,
    ) {}
}
