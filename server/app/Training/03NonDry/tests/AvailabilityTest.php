<?php

declare(strict_types=1);

namespace App\Training\NonDry03\Tests;

// NOT a FIX site. These tests are the safety net for the refactor — they
// were green as shipped and must STAY green, unchanged, while you extract
// the duplication. If your refactor turns one red, the refactor changed
// behaviour: revert the refactor, never the test.

use App\Training\NonDry03\Availability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * THE SAFETY NET. Every test here is GREEN before you touch anything, and
 * the whole point of the exercise is that they are STILL green after you
 * extract the duplicated logic into one place. Refactoring without a net
 * is just rewriting; these tests are what turn it into refactoring.
 *
 * (Class-style rather than Pest it() functions, and explicit requires,
 * because numbered directories are not valid PHP namespaces — a quirk
 * confined to the throwaway Training tree. See Exercise 02's test file.)
 */
require_once __DIR__.'/../Availability.php';

final class AvailabilityTest extends TestCase
{
    /**
     * One table of business cases, asserted against ALL THREE pasted
     * methods. It stays exactly this after the refactor — behaviour is
     * pinned; only the class's insides change.
     *
     * @return array<string, array{int, int, int, int, int, int}>
     */
    public static function availabilityCases(): array
    {
        // [onHand, damaged, reserved, inbound, safetyStock, expected]
        return [
            'plain stock, nothing held back' => [100, 0, 0, 0, 0, 100],
            'damaged units are not sellable' => [100, 10, 0, 0, 0, 90],
            'reservations come off the top' => [100, 0, 30, 0, 0, 70],
            'inbound counts toward promises' => [10, 0, 0, 25, 0, 35],
            'safety stock is held back' => [100, 0, 0, 0, 15, 85],
            'all rules at once' => [100, 10, 30, 20, 15, 65],
            'never negative: damage exceeds stock' => [5, 9, 0, 0, 0, 0],
            'never negative: reservations exceed sellable' => [20, 5, 40, 0, 0, 0],
            'never negative: safety stock exceeds projection' => [10, 0, 0, 2, 50, 0],
            'over-reserved but a truck is coming' => [20, 5, 40, 12, 0, 12],
            'empty warehouse' => [0, 0, 0, 0, 0, 0],
        ];
    }

    #[Test]
    #[DataProvider('availabilityCases')]
    public function all_three_copies_agree_on_the_business_rules(
        int $onHand,
        int $damaged,
        int $reserved,
        int $inbound,
        int $safetyStock,
        int $expected,
    ): void {
        $availability = new Availability;

        // Three assertions per row, one per pasted method. While the
        // duplication exists this is the drift alarm; after the refactor
        // it proves the extraction changed nothing.
        $this->assertSame($expected, $availability->forCheckout($onHand, $damaged, $reserved, $inbound, $safetyStock), 'forCheckout disagrees');
        $this->assertSame($expected, $availability->forReport($onHand, $damaged, $reserved, $inbound, $safetyStock), 'forReport disagrees');
        $this->assertSame($expected, $availability->forApi($onHand, $damaged, $reserved, $inbound, $safetyStock), 'forApi disagrees');
    }

    // ------------------------------------------------------------------
    // The per-class wrappers are NOT duplication — they are each class's
    // actual job, and they survive the refactor. Pin them too.
    // ------------------------------------------------------------------
}
