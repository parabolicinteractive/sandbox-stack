<?php

use App\Domain\Orders\Models\Order;

// The SPA reads a fixed set of envelope keys, listed in web/src/api/client.ts
// (PAGINATION_LINK_KEYS, PAGINATION_META_KEYS). This test asserts the REAL
// response carries them, against the real route and the real resource
// collection: not against a fixture.
//
// That distinction is the whole point. OrdersTable.spec.ts builds its own
// `makePage()` by hand to stub fetch, so it proves the table handles that
// shape, never that Laravel sends it. Drop meta.per_page from the API and
// every other suite stays green while the browser shows an empty table.
// Change the envelope? Update BOTH lists in the same commit.
it('keeps the pagination envelope the SPA relies on', function (): void {
    Order::factory()->count(2)->create();

    $body = $this->getJson('/api/orders')->assertOk()->json();

    expect(array_keys($body))->toBe(['data', 'links', 'meta']);

    expect($body['links'])->toHaveKeys(['first', 'last', 'prev', 'next']);

    // Laravel also sends meta.links and meta.path. Extra keys are harmless, so
    // this asserts presence rather than an exact list: the contract is what the
    // SPA needs, not everything the framework happens to include.
    // The row, not just the envelope. The SPA reads every one of these off
    // each order, and it went a long time reading three the API never sent.
    expect($body['data'][0])->toHaveKeys([
        'id',
        'reference',
        'status',
        'customer_email',
        'total',
        'created_at',
        'updated_at',
    ]);

    expect($body['meta'])->toHaveKeys([
        'current_page',
        'from',
        'last_page',
        'per_page',
        'to',
        'total',
    ]);
});
