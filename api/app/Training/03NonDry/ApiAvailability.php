<?php

declare(strict_types=1);

namespace App\Training\NonDry03;

/**
 * EXERCISE 03, clone three of three — and the most dangerous kind: the
 * DRIFTED copy. Whoever pasted this into the API layer "tidied up" the
 * tail while they were in here, so the last few lines no longer match the
 * other two textually. The behaviour is still identical (the tests in
 * tests/ prove it), but the next person to patch all three now has to
 * READ each copy instead of pattern-matching — which is exactly how the
 * fourth copy ends up subtly different for real.
 */
/**
 * FIX (this file is clone 3 of 3 — the DRIFTED one; compare its tail with
 * CheckoutAvailability). Copy nothing from here: after step 1 creates
 * StockAvailability from the master copy, replace this class's local math
 * with the same one-line delegation the other two get:
 *
 *     return (new StockAvailability)->availableToPromise(...);
 *
 * The drifted guard-clause tail simply gets deleted in the swap — the
 * agreement tests in tests/ prove it always computed the same answer, and
 * that deletion is the whole payoff: the drift can never happen again.
 * Rerun `pnpm run exercise -- N=03` after the swap.
 */
final class ApiAvailability
{
    /**
     * Available-to-promise, as served on /api/widgets. Same rules as
     * checkout and the report; nobody told this file's author that twice.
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

        // The "light edit": the clamp got folded into a guard clause. Same
        // maths, different shape — enough to blunt naive text diffing, not
        // enough to fool token-based clone detection on the block above.
        $projected = $uncommitted + $inbound;
        if ($projected < $safetyStock) {
            return 0;
        }

        return $projected - $safetyStock;
    }

    /**
     * API-specific shape — survives the refactor as this class's real job.
     *
     * @return array{available: int, sellable: bool}
     */
    public function payload(int $onHand, int $damaged, int $reserved, int $inbound, int $safetyStock): array
    {
        $available = $this->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock);

        return [
            'available' => $available,
            'sellable' => $available > 0,
        ];
    }
}
