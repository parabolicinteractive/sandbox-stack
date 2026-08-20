<?php

use App\Domain\Orders\Models\OrderStatus;

// The SPA duplicates this list by hand in ui/src/api/client.ts
// (ORDER_STATUSES) — there is no codegen between the stacks. This pin and
// its twin (ui/src/api/__tests__/statusContract.spec.ts) hold the same
// literal list, so whichever side drifts fails its own suite. Change the
// enum? Update BOTH tests and the SPA union in the same commit.
it('keeps the order-status contract the SPA relies on', function (): void {
    expect(array_column(OrderStatus::cases(), 'value'))
        ->toBe(['draft', 'placed', 'fulfilled']);
});
