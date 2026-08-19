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
 * FIX (this file is clone 1 of 3): extract the shared math into one
 * App\Training\NonDry03\StockAvailability class and delegate from all
 * three — the twins carry the same note. Keep tests/ green throughout.
 *
 * Run `make exercise N=03`: jscpd lists these clones; the tests in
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
