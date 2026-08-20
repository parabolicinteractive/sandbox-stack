<?php

declare(strict_types=1);

namespace App\Training\LogicBug02\Tests;

use App\Training\LogicBug02\ReorderPolicy;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests: no Laravel boot, no database — a policy this small is
 * testable in microseconds, which is exactly what makes writing the test
 * FIRST cheap enough to become a habit.
 *
 * WHY CLASS-STYLE AND NOT PEST'S it() FUNCTIONS: the Training directories
 * are numbered (02LogicBug), and Pest derives a namespace from the file
 * path for function-style tests — a path segment starting with a digit is
 * not a legal PHP namespace, so Pest refuses the file. A class that names
 * its own (valid) namespace sidesteps that. Real tests under tests/ use
 * Pest style; this trade lives only inside the throwaway Training tree,
 * which also cannot be PSR-4 autoloaded — hence the explicit require.
 */
require_once __DIR__.'/../ReorderPolicy.php';

final class ReorderPolicyTest extends TestCase
{
    // ------------------------------------------------------------------
    // The two easy cases. Both pass BEFORE the fix — which is the trap:
    // test only the comfortable inputs and the suite tells you the code
    // works when it does not.
    // ------------------------------------------------------------------

    #[Test]
    public function it_reorders_when_stock_is_below_the_threshold(): void
    {
        $policy = new ReorderPolicy;

        $this->assertTrue($policy->needsReorder(stock: 3, threshold: 12));
    }

    #[Test]
    public function it_does_not_reorder_when_stock_is_above_the_threshold(): void
    {
        $policy = new ReorderPolicy;

        $this->assertFalse($policy->needsReorder(stock: 40, threshold: 12));
    }

    // ------------------------------------------------------------------
    // The boundary. The spec says "fallen TO the threshold", so equality
    // must reorder. This is the test that is RED today — and the one a
    // test-first developer writes before the policy even exists, because
    // the spec sentence practically dictates it.
    // ------------------------------------------------------------------

    #[Test]
    // @FIXME — but NOT here. This assertion is the spec ("reorder AT the
    // threshold"), and it is correct as written. When it goes red, the
    // reflex to soften the assertion is the anti-lesson: bend the code to
    // the test, never the test to the code. The one-character change lives
    // in ../ReorderPolicy.php, next to its own @FIXME comment.
    public function it_reorders_when_stock_is_exactly_at_the_threshold(): void
    {
        $policy = new ReorderPolicy;

        $this->assertTrue($policy->needsReorder(stock: 12, threshold: 12));
    }
}
