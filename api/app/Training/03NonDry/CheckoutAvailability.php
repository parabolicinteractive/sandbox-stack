<?php

declare(strict_types=1);

namespace App\Training\NonDry03;

/**
 * EXERCISE 03 — duplication, and the tests that make removing it safe.
 *
 * Somebody needed "how many can we actually sell?" for checkout, wrote it
 * here, and it was correct. Then reporting needed it (ReportAvailability),
 * then the public API (ApiAvailability) — and each time, copy-paste was
 * five minutes while extracting felt risky. Classic. Now purchasing wants
 * damaged stock counted differently, and the change has to land in three
 * places that have already started to drift (compare the tail of
 * ApiAvailability with this one).
 *
 * FIX (this file is clone 1 of 3 — and the MASTER copy, the one that never
 * drifted). Nothing gets copied anywhere; the math MOVES exactly once:
 *
 *   1. Create StockAvailability.php in THIS directory: one class, one
 *      availableToPromise() method. Cut the body of availableToPromise()
 *      below and paste it there verbatim.
 *   2. Rerun `pnpm run exercise -- N=03` — still green (you only added).
 *   3. Replace the body below with a one-line delegation:
 *          return (new StockAvailability)->availableToPromise(...);
 *      Rerun. Green = the swap preserved behaviour.
 *   4. Do the same one-line swap in ReportAvailability and
 *      ApiAvailability (their local math gets DELETED, not moved —
 *      the master already moved in step 1). Rerun after each.
 *
 * Done when jscpd reports no clones and the tests never blinked.
 *
 * Run `pnpm run exercise -- N=03`: jscpd lists these clones; the tests in
 * tests/ are GREEN and stay green while you extract the shared logic.
 * See README.md in this directory for the walkthrough.
 */
final class CheckoutAvailability
{
    /**
     * Available-to-promise: what checkout may sell right now.
     *
     *  - damaged units are on the shelf but not sellable
     *  - reserved units are promised to open carts
     *  - inbound units are on a truck, sellable for promise purposes
     *  - safety stock is held back so a rush never strands a floor order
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
     * The one bit of this class that is genuinely checkout's own — it would
     * survive the refactor as a thin wrapper around the extracted logic.
     */
    public function canFulfil(int $quantity, int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): bool
    {
        return $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock) >= $quantity;
    }
}
