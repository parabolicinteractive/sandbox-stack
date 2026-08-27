<?php

declare(strict_types=1);

namespace App\Training\StateLeak06;

/**
 * EXERCISE 06: the bug that only exists on the SECOND request.
 *
 * Every other exercise in this tree fails the first time you run it. This
 * one passes the first time and fails the second, which is why it survives
 * code review, survives the whole gate sweep, and reaches production.
 *
 * Under php-fpm this class was harmless. The process died at the end of
 * every request and took the static with it, so the value could never be
 * seen twice. Octane keeps the process alive between requests, which is
 * where the throughput comes from and where this defect comes from.
 *
 * Note what does NOT save you: WhoAmIController builds a brand new
 * CustomerContext on every request. The state is on the class, not the
 * object, so a fresh instance reads the previous caller's value anyway.
 *
 * See README.md in this directory for the walkthrough.
 */
final class CustomerContext
{
    /**
     * @FIXME (1 of 2): `static` belongs to the class, and the class lives
     * as long as the worker. Drop the keyword so each instance carries its
     * own value:
     *   private ?string $email = null;
     */
    private static ?string $email = null;

    /**
     * @FIXME (2 of 2): `self::` writes to the shared class property, and
     * `??=` means the FIRST caller's value wins for the life of the worker.
     * Write to the instance instead:
     *   $this->email = $email;
     */
    public function remember(string $email): void
    {
        self::$email ??= $email;
    }

    public function email(): ?string
    {
        // Reading through self:: too. Becomes $this->email with the fix.
        return self::$email;
    }
}
