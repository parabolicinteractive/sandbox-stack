import { describe, expect, it } from 'vitest'

import {
    ORDER_KEYS,
    PAGINATION_LINK_KEYS,
    PAGINATION_META_KEYS,
} from '../client'

// Twin of server/tests/Feature/PaginationContractTest.php: see the note in
// client.ts. Both suites pin the same literal lists, so whichever stack drifts
// fails its own gate instead of shipping a table that renders nothing.
describe('pagination envelope contract', () => {
    it('reads the link keys the API promises', () => {
        expect(PAGINATION_LINK_KEYS).toEqual(['first', 'last', 'prev', 'next'])
    })

    it('reads the order fields the API promises', () => {
        expect(ORDER_KEYS).toEqual([
            'id',
            'reference',
            'status',
            'customer_email',
            'total',
            'created_at',
            'updated_at',
        ])
    })

    it('reads the meta keys the API promises', () => {
        expect(PAGINATION_META_KEYS).toEqual([
            'current_page',
            'from',
            'last_page',
            'per_page',
            'to',
            'total',
        ])
    })
})
