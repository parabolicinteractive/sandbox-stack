import { describe, expect, it } from 'vitest'

import { ORDER_STATUSES } from '../client'

// Twin of server/tests/Feature/StatusContractTest.php — see the note there.
// Both suites pin the same literal list; whichever stack drifts fails
// its own gate instead of shipping a dropdown that filters on statuses
// the API has never heard of.
describe('order-status contract', () => {
    it('matches the backend OrderStatus enum, in order', () => {
        expect(ORDER_STATUSES).toEqual(['draft', 'placed', 'fulfilled'])
    })
})
