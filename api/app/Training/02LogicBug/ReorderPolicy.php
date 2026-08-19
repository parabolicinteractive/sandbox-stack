<?php

declare(strict_types=1);

namespace App\Training\LogicBug02;

/**
 * EXERCISE 02 — the bug no tool can see.
 *
 * Run every gate in this repo against this class: Pint finds nothing to
 * format, Larastan finds nothing to flag — the types are perfect, the
 * style is clean, and the code is wrong. Only a test that states the
 * SPEC catches it. That is the case for writing the test first.
 *
 * See README.md in this directory for the walkthrough.
 */
final class ReorderPolicy
{
    /**
     * THE SPEC (from purchasing): "Reorder as soon as stock has fallen
     * TO the reorder threshold — do not wait for it to drop below."
     *
     * A widget with stock 12 and threshold 12 must therefore reorder.
     */
    public function needsReorder(int $stock, int $threshold): bool
    {
        // Reads naturally, compiles cleanly, passes level-5 analysis…
        // and quietly ignores the words "as soon as it has fallen TO".
        // @FIXME: one character. The spec says reorder AT the threshold, so:
        //   return $threshold >= $stock;
        // Rerun `pnpm run exercise -- N=02` and the boundary test goes green.
        return $threshold >= $stock;
    }
}
