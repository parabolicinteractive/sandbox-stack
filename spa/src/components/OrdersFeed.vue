<script setup lang="ts">
/**
 * The CURSOR flavor of pagination — pairs with `OrdersTable.vue` (offset).
 *
 * The tradeoff, spelled out:
 *
 * - **What you give up:** no total count, no page numbers, no jump-to-page.
 *   `CursorPaginated` has no `meta.total` — the type system won't even let
 *   this component promise a "412 orders" label. Only "more" or "done".
 * - **What you get:** constant-time pages at any depth. The cursor becomes
 *   `WHERE (created_at, id) < (?, ?)` against an index, so page 5,000 costs
 *   the same as page 1. Offset's `OFFSET n` scans-and-discards n rows first.
 *
 * That makes cursors the right call for feeds, infinite scroll, exports, and
 * anything a floor scanner walks sequentially — and the wrong call for a
 * back-office screen where "jump to page 40" is a real workflow.
 *
 * TanStack Query's `useInfiniteQuery` is built for exactly this shape: it
 * keeps every fetched page in one cache entry and hands us the next cursor.
 */
import { useInfiniteQuery } from '@tanstack/vue-query'
import { computed } from 'vue'

import { fetchOrdersCursor, type Order, type OrderStatus } from '../api/client'

const feedQuery = useInfiniteQuery(() => ({
    queryKey: ['orders', 'cursor'],
    // Query passes the pageParam it got from getNextPageParam back to us.
    queryFn: ({ pageParam }) =>
        fetchOrdersCursor({ cursor: pageParam, perPage: 20 }),
    // First request carries no cursor — the API returns the newest slice.
    initialPageParam: null as string | null,
    // Returning null tells Query "no more pages"; hasNextPage flips to false.
    getNextPageParam: (lastPage) => lastPage.meta.next_cursor,
}))

// Flatten [{data: [...]}, {data: [...]}] into one list. A computed over the
// cache — never a local array we push into, which would double up on refetch.
const orders = computed(
    () => feedQuery.data.value?.pages.flatMap((page) => page.data) ?? [],
)

const statusClasses: Record<OrderStatus, string> = {
    draft: 'bg-neutral-200 text-neutral-600',
    placed: 'bg-amber-100 text-amber-800',
    fulfilled: 'bg-emerald-100 text-emerald-800',
}

function formatDate(order: Order): string {
    return new Date(order.created_at).toLocaleDateString()
}
</script>

<template>
    <section>
        <ul
            class="divide-y divide-neutral-100 rounded-lg border border-neutral-200 bg-white"
        >
            <li
                v-for="order in orders"
                :key="order.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div>
                    <p class="text-sm font-medium">{{ order.reference }}</p>
                    <p class="text-xs text-neutral-500">
                        {{ formatDate(order) }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="inline-block rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="statusClasses[order.status]"
                    >
                        {{ order.status }}
                    </span>
                    <span class="text-sm tabular-nums">${{ order.total }}</span>
                </div>
            </li>
            <li
                v-if="orders.length === 0"
                class="px-4 py-6 text-center text-sm text-neutral-400"
            >
                {{
                    feedQuery.isPending.value
                        ? 'Loading orders…'
                        : 'No orders yet.'
                }}
            </li>
        </ul>

        <!-- No page numbers down here — a cursor API cannot provide them. That is
         the UX commitment this flavor makes in exchange for constant-time. -->
        <div class="mt-3 flex justify-center">
            <button
                v-if="feedQuery.hasNextPage.value"
                type="button"
                class="rounded-md border border-neutral-300 bg-white px-4 py-1.5 text-sm hover:bg-neutral-50 disabled:opacity-40"
                :disabled="feedQuery.isFetchingNextPage.value"
                @click="feedQuery.fetchNextPage()"
            >
                {{
                    feedQuery.isFetchingNextPage.value
                        ? 'Loading…'
                        : 'Load more'
                }}
            </button>
            <p v-else-if="orders.length > 0" class="text-sm text-neutral-400">
                You're all caught up.
            </p>
        </div>
    </section>
</template>
