<?php

declare(strict_types=1);

namespace App\Training\StateLeak06\Tests;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Two requests, one test method, deliberately.
 *
 * A test method per request would not reproduce anything: PHPUnit rebuilds
 * the application between methods, and rebuilding is exactly what Octane
 * stops doing. Both requests here go through one long-lived PHP process,
 * which is what a worker is.
 *
 * Class-style rather than Pest it() functions because numbered Training
 * directories are not valid PHP namespaces. See Exercise 02's test file.
 * The controller needs no require here: routes/api.php pulls in
 * routes/training.php on every boot, which loads it.
 */
final class CustomerContextTest extends TestCase
{
    #[Test]
    public function it_answers_each_caller_with_their_own_identity(): void
    {
        // Request one. This assertion passes before the fix and after it,
        // which is the trap: a suite that stops here reports all green.
        $this->withHeader('X-Customer-Email', 'alice@example.com')
            ->getJson('/api/training/whoami')
            ->assertOk()
            ->assertJson(['customer' => 'alice@example.com']);

        // Request two, a different caller on the same worker. Nothing about
        // this request mentions Alice.
        $this->withHeader('X-Customer-Email', 'bob@example.com')
            ->getJson('/api/training/whoami')
            ->assertOk()
            ->assertJson(['customer' => 'bob@example.com']);
    }
}
