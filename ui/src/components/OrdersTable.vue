<script setup lang="ts">
/**
 * The OFFSET flavor of pagination — pairs with `OrdersFeed.vue` (cursor).
 *
 * This component owns page/sort/filter state, TanStack Query owns fetching and
 * caching, and TanStack Table coordinates the table state — it does NOT slice
 * or sort anything here. `manualPagination`/`manualSorting` tell it the server
 * already did that work; the table just needs to know where we are.
 *
 * Offset pagination buys the footer you see below: real page numbers, a total,
 * jump-to-anywhere. The API pays for it — `OFFSET n` scans and discards n rows,
 * so page 500 of a big table costs hundreds of ms where page 1 cost 5. The
 * API-side controller comment carries the measurements; the cursor flavor next
 * door is the escape hatch when a screen doesn't need page numbers.
 */
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import {
    createColumnHelper,
    FlexRender,
    type PaginationState,
    rowPaginationFeature,
    rowSortingFeature,
    type SortingState,
    tableFeatures,
    useTable,
} from '@tanstack/vue-table'
import { computed, ref } from 'vue'

import {
    fetchOrders,
    type Order,
    ORDER_STATUSES,
    type OrderStatus,
} from '../api/client'

// --- State we own. The table coordinates these; the server consumes them. ---
const pagination = ref<PaginationState>({ pageIndex: 0, pageSize: 15 })
const sorting = ref<SortingState>([{ id: 'created_at', desc: true }])
const status = ref<OrderStatus | ''>('')

// spatie/laravel-query-builder encodes direction as a leading '-'.
const sortParam = computed(() =>
    sorting.value[0]?.desc ? ('-created_at' as const) : ('created_at' as const),
)

// The options-FUNCTION form matters: only refs read *inside* it become
// reactive dependencies. Every server-side input sits in the queryKey, so a
// page/filter/sort change is automatically a different cache entry.
const ordersQuery = useQuery(() => ({
    queryKey: [
        'orders',
        'offset',
        pagination.value.pageIndex,
        pagination.value.pageSize,
        status.value,
        sortParam.value,
    ],
    queryFn: () =>
        fetchOrders({
            // TanStack counts pages from 0, Laravel from 1. Convert exactly once.
            page: pagination.value.pageIndex + 1,
            perPage: pagination.value.pageSize,
            status: status.value,
            sort: sortParam.value,
        }),
    // Keep showing the previous page while the next loads — no blank flash.
    placeholderData: keepPreviousData,
}))

// computed, never a one-time copy: a `ref(query.data.value)` snapshot would
// drift from the cache on every refetch.
const orders = computed(() => ordersQuery.data.value?.data ?? [])
const rowCount = computed(() => ordersQuery.data.value?.meta.total ?? 0)

// v9 registers features explicitly — unused ones stay out of the bundle.
// No row-model factories here: the server paginates and sorts for us.
const features = tableFeatures({ rowPaginationFeature, rowSortingFeature })

const columnHelper = createColumnHelper<typeof features, Order>()
// helper.columns() is what makes the mixed-value array infer correctly in v9
// (each column has a different TValue; the wrapper unifies them).
const columns = columnHelper.columns([
    columnHelper.accessor('reference', {
        header: 'Reference',
        enableSorting: false,
    }),
    columnHelper.accessor('status', { header: 'Status', enableSorting: false }),
    columnHelper.accessor('total', {
        header: 'Total',
        enableSorting: false,
        cell: (info) => `$${info.getValue()}`,
    }),
    columnHelper.accessor('created_at', {
        header: 'Created',
        // The only sortable column — and the API whitelists the same set, so the
        // UI can never request a sort the server refuses.
        enableSorting: true,
        cell: (info) => new Date(info.getValue()).toLocaleDateString(),
    }),
])

const table = useTable({
    features,
    columns,
    // Pass the computed itself, never `orders.value` — `.value` is a snapshot
    // and the table would be frozen on the first page forever.
    data: orders,
    // Without the server total, the table can't know where the last page is.
    rowCount,
    manualPagination: true,
    manualSorting: true,
    // Toggle flips asc/desc only; a third "unsorted" click would mean an
    // unordered OFFSET walk, which repeats and skips rows between pages.
    enableSortingRemoval: false,
    state: computed(() => ({
        pagination: pagination.value,
        sorting: sorting.value,
    })),
    // Table callbacks hand you a value OR an updater function of the previous
    // value (like React's setState). Resolve both or state silently corrupts.
    onPaginationChange: (updater) => {
        pagination.value =
            typeof updater === 'function' ? updater(pagination.value) : updater
    },
    onSortingChange: (updater) => {
        sorting.value =
            typeof updater === 'function' ? updater(sorting.value) : updater
    },
})

function onStatusChange(event: Event) {
    status.value = (event.target as HTMLSelectElement).value as OrderStatus | ''
    // Manual mode means WE reset the page on filter change. Staying on page 12
    // of a filter that only has 2 pages renders an empty table.
    pagination.value = { ...pagination.value, pageIndex: 0 }
}

const pageCount = computed(() =>
    Math.max(1, Math.ceil(rowCount.value / pagination.value.pageSize)),
)

// Windowed page list: 1 … 6 7 [8] 9 10 … 412. Only offset pagination can
// render this footer at all — meta.total and last_page make it possible.
const pageNumbers = computed<Array<number | '…'>>(() => {
    const current = pagination.value.pageIndex + 1
    const last = pageCount.value
    const window = [current - 1, current, current + 1].filter(
        (p) => p > 1 && p < last,
    )
    const items: Array<number | '…'> = [1]
    if (window[0] !== undefined && window[0] > 2) items.push('…')
    items.push(...window)
    const lastInWindow = window[window.length - 1]
    if (lastInWindow !== undefined && lastInWindow < last - 1) items.push('…')
    if (last > 1) items.push(last)
    return items
})

// One badge style per status — a lookup table instead of nested ternaries.
// All classes are static strings, so Tailwind's scanner sees every one.
const statusClasses: Record<OrderStatus, string> = {
    draft: 'bg-neutral-200 text-neutral-600',
    placed: 'bg-amber-100 text-amber-800',
    fulfilled: 'bg-emerald-100 text-emerald-800',
}
</script>

<template>
    <section>
        <!-- Toolbar: the status filter is server-side — it becomes filter[status]
         in the URL, not an in-memory row filter. -->
        <div class="mb-3 flex items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm text-neutral-600">
                Status
                <select
                    class="rounded-md border border-neutral-300 bg-white px-2 py-1 text-sm"
                    :value="status"
                    @change="onStatusChange"
                >
                    <option value="">All</option>
                    <option
                        v-for="option in ORDER_STATUSES"
                        :key="option"
                        :value="option"
                    >
                        {{ option }}
                    </option>
                </select>
            </label>
            <span
                v-if="ordersQuery.isFetching.value"
                class="text-xs text-neutral-400"
            >
                Refreshing…
            </span>
        </div>

        <div
            class="overflow-x-auto rounded-lg border border-neutral-200 bg-white"
        >
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50">
                    <tr
                        v-for="headerGroup in table.getHeaderGroups()"
                        :key="headerGroup.id"
                    >
                        <th
                            v-for="header in headerGroup.headers"
                            :key="header.id"
                            class="px-3 py-2 font-medium text-neutral-600"
                        >
                            <!-- Sortable headers become buttons; toggleSorting() routes
                   through onSortingChange, which refetches via the queryKey. -->
                            <button
                                v-if="header.column.getCanSort()"
                                type="button"
                                class="flex items-center gap-1 hover:text-neutral-900"
                                @click="header.column.toggleSorting()"
                            >
                                <FlexRender :header="header" />
                                <span aria-hidden="true">
                                    {{
                                        header.column.getIsSorted() === 'desc'
                                            ? '↓'
                                            : '↑'
                                    }}
                                </span>
                            </button>
                            <FlexRender
                                v-else-if="!header.isPlaceholder"
                                :header="header"
                            />
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in table.getRowModel().rows"
                        :key="row.id"
                        class="border-b border-neutral-100 last:border-b-0"
                    >
                        <td
                            v-for="cell in row.getAllCells()"
                            :key="cell.id"
                            class="px-3 py-2"
                        >
                            <!-- Status gets bespoke markup; everything else renders through
                   the column def so formatting stays beside the column. -->
                            <span
                                v-if="cell.column.id === 'status'"
                                class="inline-block rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="statusClasses[row.original.status]"
                            >
                                {{ row.original.status }}
                            </span>
                            <FlexRender v-else :cell="cell" />
                        </td>
                    </tr>
                    <tr v-if="orders.length === 0">
                        <td
                            class="px-3 py-6 text-center text-neutral-400"
                            :colspan="columns.length"
                        >
                            {{
                                ordersQuery.isPending.value
                                    ? 'Loading orders…'
                                    : 'No orders match.'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- The footer only offset pagination can afford: totals and page numbers. -->
        <nav
            class="mt-3 flex items-center justify-between gap-3 text-sm"
            aria-label="Pagination"
        >
            <p class="text-neutral-500">{{ rowCount }} orders</p>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="rounded-md border border-neutral-300 px-2 py-1 disabled:opacity-40"
                    :disabled="!table.getCanPreviousPage()"
                    @click="table.previousPage()"
                >
                    Prev
                </button>
                <template v-for="(item, index) in pageNumbers" :key="index">
                    <span v-if="item === '…'" class="px-1 text-neutral-400"
                        >…</span
                    >
                    <button
                        v-else
                        type="button"
                        class="rounded-md px-2 py-1"
                        :class="
                            item === pagination.pageIndex + 1
                                ? 'bg-brand font-medium text-white'
                                : 'text-neutral-600 hover:bg-neutral-100'
                        "
                        @click="table.setPageIndex(item - 1)"
                    >
                        {{ item }}
                    </button>
                </template>
                <button
                    type="button"
                    class="rounded-md border border-neutral-300 px-2 py-1 disabled:opacity-40"
                    :disabled="!table.getCanNextPage()"
                    @click="table.nextPage()"
                >
                    Next
                </button>
            </div>
        </nav>
    </section>
</template>
