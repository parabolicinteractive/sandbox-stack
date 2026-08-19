<?php

declare(strict_types=1);

namespace App\Training\StaticAnalysis01;

/**
 * EXERCISE 01 — the tool finds it before you run anything.
 *
 * This class contains two real bugs. Nothing crashes when you read it, and
 * nothing crashes until an unknown SKU shows up in production at 2am. Run
 * `pnpm run exercise -- N=01` and Larastan points at both lines without executing
 * a single line of code. That is the whole lesson.
 *
 * See README.md in this directory for the walkthrough.
 */
final class StockReport
{
    /** @var array<string, Widget> */
    private array $catalog;

    public function __construct()
    {
        // A hard-coded catalog keeps the exercise dependency-free. Real code
        // would query the database; the bugs below would be identical.
        $this->catalog = [
            'WID-001' => new Widget('WID-001', 'Anvil (small)', 1999, 40),
            'WID-002' => new Widget('WID-002', 'Anvil (large)', 4999, 12),
            'WID-003' => new Widget('WID-003', 'Rocket skates', 12999, 0),
        ];
    }

    /**
     * The `?Widget` return type is honest: an unknown SKU yields null.
     * Honest types are what give the analyser something to check — the
     * bugs below are only findable because this signature tells the truth.
     */
    public function find(string $sku): ?Widget
    {
        return $this->catalog[$sku] ?? null;
    }

    /**
     * BUG 1 — nullable dereference.
     *
     * find() can return null, and nothing here checks for it. Pass a SKU
     * that is not in the catalog and this line throws
     * "Attempt to read property on null" — at runtime, in front of a user.
     */
    public function lineTotal(string $sku, int $quantity): string
    {
        $widget = $this->find($sku);

        // @FIXME: handle the null before dereferencing — mirror reportLine():
        //   if ($widget === null) {
        //       return "unknown sku: {$sku}";
        //   }
        // property.nonObject disappears and the runtime crash with it.
        if ($widget === null) {
            return "unknown sku: {$sku}";
        }

        return $this->formatCents($widget->unitPriceCents * $quantity);
    }

    /**
     * BUG 2 — wrong argument type.
     *
     * formatCents() wants the price in integer cents; this hands it a
     * pre-formatted string. PHP would happily coerce or TypeError at
     * runtime depending on strict_types — the analyser rejects it now.
     */
    public function reportLine(string $sku): string
    {
        $widget = $this->find($sku);

        if ($widget === null) {
            return "unknown sku: {$sku}";
        }

        // @FIXME: hand formatCents() the integer it asks for — change to
        //   $this->formatCents($widget->unitPriceCents)
        // (formatCents already does the /100 and the formatting itself).
        return $widget->name.' — '.$this->formatCents($widget->unitPriceCents);
    }

    private function formatCents(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
