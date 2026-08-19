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
 * FIX — the full walkthrough, no guessing. This file is clone 1 of 3 and
 * the MASTER copy (the one that never drifted). You will NOT copy methods
 * around; the math moves out of here exactly once, then all three clones
 * call it.
 *
 * STEP 1 — create a new file, right next to this one:
 *   api/app/Training/03NonDry/StockAvailability.php
 * containing exactly this (it is this class's availableToPromise(),
 * moved — nothing else):
 *
 *   <?php
 *
 *   declare(strict_types=1);
 *
 *   namespace App\Training\NonDry03;
 *
 *   final class StockAvailability
 *   {
 *       public function availableToPromise(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
 *       {
 *           // paste the ENTIRE body of availableToPromise() from THIS
 *           // file here, unchanged — all ~17 lines, $sellable through
 *           // return $available;
 *       }
 *   }
 *
 * STEP 2 — run `pnpm run exercise -- N=03`. Tests still green: you only
 * ADDED a file, nothing changed behaviour.
 *
 * STEP 3 — back in THIS file: delete the whole body of
 * availableToPromise() (everything between its braces) and replace it
 * with this single line:
 *
 *   return (new StockAvailability)->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);
 *
 * Run the exercise again. Green = the swap preserved behaviour.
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
 *
 * STEP 4 — open ReportAvailability.php, then ApiAvailability.php, and do
 * the same one-line replacement in each (their FIX comments repeat the
 * exact line). Their local math is DELETED, not moved — the master
 * already moved in step 1. Run the exercise after each file.
 *
 * DONE when jscpd reports no clones and the tests never blinked.
 * * Run `pnpm run exercise -- N=03`: jscpd lists these clones; the tests in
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
