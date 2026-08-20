<?php

declare(strict_types=1);

namespace App\Training\NonDry03;

/**
 * EXERCISE 03 — duplication, and the tests that make removing it safe.
 * Everything happens in THIS ONE FILE.
 *
 * The available-to-promise math got pasted three times as checkout,
 * reporting, and the public API each needed it. The third copy has drifted
 * in shape (same answer, different code — look at forApi()). The next
 * business-rule change has to land in three places. That is the loan
 * coming due.
 *
 * @FIXME — two edits per method, three methods, nothing else:
 *
 *   1. UNCOMMENT the delegation line at the top of the method.
 *   2. DELETE its marked block ("DELETE FROM HERE" … "TO HERE").
 *
 * The shared private method at the bottom ALREADY EXISTS — you create
 * nothing and copy nothing. Run `pnpm run exercise -- N=03` before, during,
 * and after. The tests in tests/ must stay green after every edit: green
 * means the refactor changed structure, not behaviour. That net is the
 * actual lesson.
 *
 * (The drifted forApi() copy does not even show in the clone report —
 * reshaped clones evade token scanners. Only the agreement tests prove it
 * always computed the same answer. Detectors have limits; nets do not.)
 */
final class Availability
{
    /**
     * What checkout may sell right now.
     */
    public function forCheckout(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
    {
        // @FIXME — uncomment this line, then delete the marked block below:
        // return $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);

        // --- DELETE FROM HERE (pasted copy #1) ---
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
        // --- TO HERE ---
    }

    /**
     * The same number for the morning stock report.
     */
    public function forReport(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
    {
        // @FIXME — uncomment this line, then delete the marked block below:
        // return $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);

        // --- DELETE FROM HERE (pasted copy #2) ---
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
        // --- TO HERE ---
    }

    /**
     * The same number for the public API — and THIS copy drifted: someone
     * folded the final clamp into a guard clause. Same answer, new shape.
     */
    public function forApi(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
    {
        // @FIXME — uncomment this line, then delete the marked block below:
        // return $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);

        // --- DELETE FROM HERE (pasted copy #3, the drifted one) ---
        $sellable = $onHand - $damaged;
        if ($sellable < 0) {
            $sellable = 0;
        }

        $uncommitted = $sellable - $reserved;
        if ($uncommitted < 0) {
            $uncommitted = 0;
        }

        $projected = $uncommitted + $inbound;
        if ($projected < $safetyStock) {
            return 0;
        }

        return $projected - $safetyStock;
        // --- TO HERE ---
    }

    /**
     * The one true copy — the extraction target, shipped ready so the
     * exercise is deletion, not creation.
     */
    private function availableToPromise(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): int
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
}
