<?php

declare(strict_types=1);

namespace App\Training\NonDry03;

/**
 * EXERCISE 03, clone two of three. The inventory report needed the same
 * available-to-promise number checkout already computed, and the deadline
 * said copy-paste. Diff this against CheckoutAvailability: the core method
 * is character-for-character identical. jscpd will say so with line
 * numbers — run `pnpm run exercise -- N=03`.
 */
/**
 * FIX (clone 2 of 3) — do this AFTER CheckoutAvailability's steps 1–3
 * created StockAvailability.php (read the walkthrough there first).
 *
 * In THIS file, ONE change: inside availableToPromise(), delete every
 * line between the opening { and closing } and replace them with:
 *
 *   return (new StockAvailability)->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);
 *
 * ABOUT THE IMPORT (your editor may underline StockAvailability with
 * "class not imported" — PHP Namespace Resolver does): no `use` statement
 * is needed or wanted. PHP resolves bare class names within their own
 * namespace (this whole directory is App\Training\NonDry03), and Pint
 * ENFORCES that style — it strips a same-namespace import as unused on
 * the next commit (verified in this repo). The squiggle is the extension
 * not modeling same-namespace resolution. Trust the gates: if Pint and
 * Larastan are green, the code is right.
 *
 * That's it. You are deleting this file's private copy of the math and
 * calling the shared one instead. Copy nothing FROM this file.
 * Immediately run `pnpm run exercise -- N=03` — green means behaviour
 * did not change; the tests are the net.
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
