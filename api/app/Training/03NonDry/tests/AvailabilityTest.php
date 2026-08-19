<?php

declare(strict_types=1);

namespace App\Training\NonDry03\Tests;

// NOT a FIX site. These tests are the safety net for the refactor — they
// were green as shipped and must STAY green, unchanged, while you extract
// the duplication. If your refactor turns one red, the refactor changed
// behaviour: revert the refactor, never the test.

use App\Training\NonDry03\ApiAvailability;
use App\Training\NonDry03\CheckoutAvailability;
use App\Training\NonDry03\ReportAvailability;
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
require_once __DIR__.'/../CheckoutAvailability.php';
require_once __DIR__.'/../ReportAvailability.php';
require_once __DIR__.'/../ApiAvailability.php';

final class AvailabilityTest extends TestCase
{
    /**
     * One table of business cases, asserted against ALL THREE copies.
     * When the duplication collapses into a single class, point these
     * rows at it and delete nothing else — behaviour is pinned.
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
        $checkout = new CheckoutAvailability;
        $report = new ReportAvailability;
        $api = new ApiAvailability;

        // Three assertions per row, one per copy. While the duplication
        // exists this is the drift alarm; after the refactor it proves the
        // extraction changed nothing.
        $this->assertSame($expected, $checkout->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock), 'CheckoutAvailability disagrees');
        $this->assertSame($expected, $report->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock), 'ReportAvailability disagrees');
        $this->assertSame($expected, $api->availableToPromise($onHand, $damaged, $reserved, $inbound, $safetyStock), 'ApiAvailability disagrees');
    }

    // ------------------------------------------------------------------
    // The per-class wrappers are NOT duplication — they are each class's
    // actual job, and they survive the refactor. Pin them too.
    // ------------------------------------------------------------------

    #[Test]
    public function checkout_can_fulfil_when_enough_is_available(): void
    {
        $checkout = new CheckoutAvailability;

        $this->assertTrue($checkout->canFulfil(quantity: 65, onHand: 100, damaged: 10, reserved: 30, inbound: 20, safetyStock: 15));
        $this->assertFalse($checkout->canFulfil(quantity: 66, onHand: 100, damaged: 10, reserved: 30, inbound: 20, safetyStock: 15));
    }

    #[Test]
    public function report_formats_a_human_readable_line(): void
    {
        $report = new ReportAvailability;

        $this->assertSame(
            'WID-001: 65 available to promise',
            $report->reportLine('WID-001', onHand: 100, damaged: 10, reserved: 30, inbound: 20, safetyStock: 15),
        );
    }

    #[Test]
    public function api_payload_reports_sellability(): void
    {
        $api = new ApiAvailability;

        $this->assertSame(
            ['available' => 65, 'sellable' => true],
            $api->payload(onHand: 100, damaged: 10, reserved: 30, inbound: 20, safetyStock: 15),
        );
        $this->assertSame(
            ['available' => 0, 'sellable' => false],
            $api->payload(onHand: 0, damaged: 0, reserved: 0, inbound: 0, safetyStock: 10),
        );
    }
}
