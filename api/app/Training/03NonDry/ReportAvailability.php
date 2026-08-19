<?php

declare(strict_types=1);

namespace App\Training\NonDry03;

/**
 * EXERCISE 03, clone two of three. The inventory report needed the same
 * available-to-promise number checkout already computed, and the deadline
 * said copy-paste. Diff this against CheckoutAvailability: the core method
 * is character-for-character identical. jscpd will say so with line
 * numbers — run `make exercise N=03`.
 */
/**
 * FIX (this file is clone 2 of 3): extract the shared math into one
 * App\Training\NonDry03\StockAvailability class, delegate from here, and
 * keep the tests in tests/ green the whole way — they are the safety net
 * that makes this refactor boring instead of brave. README.md, step 2-3.
 */
final class ReportAvailability
{
    /**
     * Available-to-promise, as printed in the nightly inventory report.
     * (Copied from CheckoutAvailability on a Friday. You can tell.)
     */
    public function availableToPromise(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
    {
        $sellable = $onHand - $damaged;
        if ($sellable < 0) {
            $sellable = 0;
        }

        $uncommitted = $sellable - $reserved;
        if ($uncommitted < 0) {
            $uncommitted = 0;
        }

        $projected = $uncommitted + $inbound;

        $available = $projected - $safetyStock;
        if ($available < 0) {
            return 0;
        }

        return $available;
    }

    /**
     * Report-specific presentation — this part is not duplication and
     * would stay here after the refactor.
     */
    public function reportLine(string $sku, int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): string
    {
        $available = $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);

        return sprintf('%s: %d available to promise', $sku, $available);
    }
}
