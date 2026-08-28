/**
 * Seam-level test for OrdersTable.
 *
 * The seam is deliberate: we stub `fetch` (the component's only side effect)
 * and assert on the DOM (its only output). Nothing here reaches into TanStack
 * internals, component state, or private methods, so the table can be
 * refactored freely and this test only breaks when *behavior* breaks.
 */
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import type { Order, Paginated } from '../../api/client'
import OrdersTable from '../OrdersTable.vue'

const PER_PAGE = 15
const TOTAL = 45

function makeOrder(id: number): Order {
    return {
        id,
        reference: `ORD-${String(id).padStart(4, '0')}`,
        customer_email: `customer${id}@example.com`,
        status: 'placed',
        total: '19.99',
        created_at: '2026-08-18T12:00:00.000000Z',
        updated_at: '2026-08-18T12:00:00.000000Z',
    }
}

/** Builds the wire shape Laravel's paginate() + ResourceCollection emits. */
function makePage(page: number): Paginated<Order> {
    const first = (page - 1) * PER_PAGE + 1
    return {
        data: Array.from({ length: PER_PAGE }, (_, i) => makeOrder(first + i)),
        links: { first: null, last: null, prev: null, next: null },
        meta: {
            current_page: page,
            from: first,
            last_page: Math.ceil(TOTAL / PER_PAGE),
            per_page: PER_PAGE,
            to: first + PER_PAGE - 1,
            total: TOTAL,
        },
    }
}

/** jsdom has no fetch; a bare object with the members apiGet uses is enough. */
function stubFetch() {
    const fetchMock = vi.fn((input: RequestInfo | URL) => {
        const url = new URL(String(input), 'http://localhost')
        const page = Number(url.searchParams.get('page') ?? '1')
        return Promise.resolve({
            ok: true,
            status: 200,
            json: () => Promise.resolve(makePage(page)),
        } as unknown as Response)
    })
    vi.stubGlobal('fetch', fetchMock)
    return fetchMock
}

function mountTable() {
    // A fresh QueryClient per mount keeps tests isolated from each other's
    // cache. retry: false, or a failing query stalls the test retrying.
    const queryClient = new QueryClient({
        defaultOptions: { queries: { retry: false } },
    })
    return mount(OrdersTable, {
        global: { plugins: [[VueQueryPlugin, { queryClient }]] },
    })
}

async function untilSettled(assertion: () => void) {
    // fetch resolves on a microtask, vue-query notifies on another, Vue then
    // patches the DOM. waitFor polls until the whole chain has flushed.
    await flushPromises()
    await vi.waitFor(assertion)
}

afterEach(() => {
    vi.unstubAllGlobals()
    vi.restoreAllMocks()
})

describe('OrdersTable', () => {
    it('renders a row per order from the first page', async () => {
        const fetchMock = stubFetch()
        const wrapper = mountTable()

        await untilSettled(() => {
            expect(wrapper.findAll('tbody tr')).toHaveLength(PER_PAGE)
        })

        // Spot-check content, not just count: first and last order of page 1.
        expect(wrapper.text()).toContain('ORD-0001')
        expect(wrapper.text()).toContain('ORD-0015')

        // The initial request asked for page 1 (Laravel is 1-based).
        const firstUrl = String(fetchMock.mock.calls[0]?.[0])
        expect(firstUrl).toContain('/api/orders')
        expect(firstUrl).toContain('page=1')
    })

    it('refetches with page+1 when Next is clicked', async () => {
        const fetchMock = stubFetch()
        const wrapper = mountTable()

        await untilSettled(() => {
            expect(wrapper.text()).toContain('ORD-0001')
        })

        // Find the button by its visible label: the same way a user does.
        const next = wrapper.findAll('button').find((b) => b.text() === 'Next')
        expect(next).toBeDefined()
        await next?.trigger('click')

        await untilSettled(() => {
            // The new request carries page=2 ...
            const lastUrl = String(fetchMock.mock.calls.at(-1)?.[0])
            expect(lastUrl).toContain('page=2')
            // ... and the DOM now shows page 2's rows, not page 1's.
            expect(wrapper.text()).toContain('ORD-0016')
            expect(wrapper.text()).not.toContain('ORD-0001')
        })
    })
})
