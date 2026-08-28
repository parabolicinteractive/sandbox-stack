/**
 * Typed fetch wrapper for the Laravel API.
 *
 * Why a wrapper at all? Three reasons, and they are all about seams:
 *
 * 1. **One place to mock.** Tests stub `fetch` (or this module) once and every
 *    component is covered. No component ever calls `fetch` directly.
 * 2. **One place for error semantics.** `fetch` does NOT reject on 4xx/5xx,
 *    only on network failure. Forgetting that is the classic fetch bug, so the
 *    check lives here exactly once.
 * 3. **One place for the wire contract.** The types below mirror what Laravel
 *    API Resources actually serialize (snake_case, decimals as strings). When
 *    the API changes shape, `vue-tsc` points at every component that cares.
 */

/**
 * Order lifecycle states, mirroring the PHP enum on the API side.
 *
 * A union of literals: not `string`, so a typo like `'canceled'` is a
 * compile error here, instead of a filter that silently matches nothing in
 * production. See `src/trials/00-typescript/order-status/` for the paired demo.
 */
export type OrderStatus = 'draft' | 'placed' | 'fulfilled'

/** Every status, in one place, for building `<select>` options and the like. */
export const ORDER_STATUSES: readonly OrderStatus[] = [
    'draft',
    'placed',
    'fulfilled',
]

/**
 * A widget in the sample catalog.
 *
 * `unit_price` is a **string**, not a number. Laravel serializes decimal
 * columns as strings on purpose: JSON numbers are IEEE-754 floats, and money
 * in floats loses cents. Parse at the edge if you must do math.
 */
export interface Widget {
    id: number
    sku: string
    name: string
    unit_price: string
    stock: number
}

/** One line on an order. `widget` is present only when the API eager-loads it. */
export interface OrderLine {
    id: number
    order_id: number
    widget_id: number
    quantity: number
    unit_price: string
    line_total: string
    widget?: Widget
}

/**
 * An order as `GET /api/orders` serializes it.
 *
 * Timestamps are ISO-8601 strings (`2026-08-18T14:03:22.000000Z`), which sort
 * lexicographically: handy, but are still strings until you `new Date()`
 * them. `lines` is optional because index endpoints usually omit relations.
 */
export interface Order {
    id: number
    reference: string
    status: OrderStatus
    customer_email: string
    total: string
    lines?: OrderLine[]
    created_at: string
    updated_at: string
}

/**
 * **Offset pagination**: the shape Laravel's `paginate()` produces through a
 * ResourceCollection.
 *
 * You get `total` and `last_page`, so the UI can show "page 7 of 412" and jump
 * anywhere. The price is paid by the database: `OFFSET 6000` scans and throws
 * away 6000 rows first. Cheap on page 1, hundreds of ms deep in a big table.
 * The API-side controller comment has the numbers; `CursorPaginated` below is
 * the alternative.
 *
 * `<T>` is a type parameter: the envelope is declared once here with a hole
 * where the payload goes, so `Paginated<Order>` and `Paginated<Widget>` are
 * both checked without a second interface. src/trials/00-typescript/api-response walks
 * through that with a JavaScript twin beside it.
 */
export interface Paginated<T> {
    data: T[]
    links: {
        first: string | null
        last: string | null
        prev: string | null
        next: string | null
    }
    meta: {
        current_page: number
        from: number | null
        last_page: number
        per_page: number
        to: number | null
        total: number
    }
}

/**
 * The envelope keys the SPA actually reads, named once at runtime so a test can
 * pin them. Twin of `server/tests/Feature/PaginationContractTest.php`, which
 * asserts Laravel's real response carries every key listed here.
 *
 * Without this pair, `meta.per_page` could be renamed on the API and every
 * suite would stay green: the backend tests assert Laravel against Laravel, and
 * the frontend tests feed the table a fixture written by hand in the test file.
 * Both green, table empty in a browser. This is the seam, pinned from both
 * sides: the same trick `ORDER_STATUSES` plays for the status list.
 *
 * Laravel sends more than this (`meta.links`, `meta.path`). Extra keys are
 * harmless; these are the ones whose absence breaks the table.
 */
/**
 * The fields the table reads off each order. Twin of the assertion in
 * server/tests/Feature/PaginationContractTest.php.
 *
 * This list exists because the envelope was pinned and the row was not. The
 * SPA declared `reference`, `total` and `updated_at`, the API sent none of
 * them, both suites stayed green, and the table rendered a blank column and
 * the string "$undefined" to anyone who opened it. Pinning the envelope alone
 * proves the page arrives, not that the rows inside it are the rows this code
 * was written against.
 */
export const ORDER_KEYS: readonly (keyof Order)[] = [
    'id',
    'reference',
    'status',
    'customer_email',
    'total',
    'created_at',
    'updated_at',
]

export const PAGINATION_LINK_KEYS: readonly (keyof Paginated<unknown>['links'])[] =
    ['first', 'last', 'prev', 'next']

export const PAGINATION_META_KEYS: readonly (keyof Paginated<unknown>['meta'])[] =
    ['current_page', 'from', 'last_page', 'per_page', 'to', 'total']

/**
 * **Cursor pagination**: the shape Laravel's `cursorPaginate()` produces.
 *
 * Note what is *missing* compared to `Paginated`: no `total`, no `last_page`,
 * no `current_page`. A cursor is an opaque "continue after this row" token
 * that becomes `WHERE (col, id) > (?, ?)` against an index: constant time at
 * any depth. The tradeoff is a UX commitment: no page numbers, no jump-to-page,
 * no "412 results". Only prev/next. Pick per screen, not per project.
 */
export interface CursorPaginated<T> {
    data: T[]
    links: {
        first: null
        last: null
        prev: string | null
        next: string | null
    }
    meta: {
        path: string
        per_page: number
        next_cursor: string | null
        prev_cursor: string | null
    }
}

/**
 * Thrown when the API answers with a non-2xx status.
 *
 * Exists so callers can `catch` and branch on `status` (401 → login,
 * 422 → validation) instead of string-matching messages.
 */
export class ApiError extends Error {
    readonly status: number

    constructor(status: number, message: string) {
        super(message)
        this.name = 'ApiError'
        this.status = status
    }
}

/** Values we allow in a query string. `undefined`/`null`/`''` are dropped. */
type QueryParams = Record<string, string | number | null | undefined>

/**
 * GET a JSON payload from the API.
 *
 * The generic `T` is a **promise you make to the compiler**, not something it
 * verifies against the wire: runtime validation (e.g. zod) is a later
 * exercise. The value is that the promise is written down once, here, instead
 * of re-guessed in every component.
 */
export async function apiGet<T>(
    path: string,
    params: QueryParams = {},
): Promise<T> {
    const search = new URLSearchParams()
    for (const [key, value] of Object.entries(params)) {
        // Skip empties so "no filter" produces /api/orders, not /api/orders?filter[status]=
        if (value !== undefined && value !== null && value !== '') {
            search.set(key, String(value))
        }
    }
    const query = search.toString()

    const response = await fetch(query ? `${path}?${query}` : path, {
        headers: { Accept: 'application/json' },
    })

    // fetch resolves on 404s and 500s; only network failure rejects. Normalize
    // "HTTP said no" into a thrown error so TanStack Query sees it as one.
    if (!response.ok) {
        throw new ApiError(
            response.status,
            `GET ${path} responded ${response.status}`,
        )
    }

    return (await response.json()) as T
}

/** Inputs for the offset-paginated order list. */
export interface OrdersQuery {
    /** 1-based, Laravel's convention. (TanStack Table's pageIndex is 0-based: convert at the call site.) */
    page?: number
    perPage?: number
    /** Empty string means "no filter" and is omitted from the URL. */
    status?: OrderStatus | ''
    /** spatie/laravel-query-builder convention: leading `-` means descending. */
    sort?: 'created_at' | '-created_at'
}

/**
 * `GET /api/orders`: offset flavor. Backs `OrdersTable.vue`.
 *
 * `filter[status]` is the spatie/laravel-query-builder convention: filters are
 * namespaced under `filter[...]` so they can never collide with `page`/`sort`.
 */
export function fetchOrders(
    query: OrdersQuery = {},
): Promise<Paginated<Order>> {
    return apiGet<Paginated<Order>>('/api/orders', {
        page: query.page,
        per_page: query.perPage,
        'filter[status]': query.status,
        sort: query.sort,
    })
}

/** Inputs for the cursor-paginated order feed. */
export interface OrdersCursorQuery {
    /** Opaque token from `meta.next_cursor`. Omit (or null) for the first page. */
    cursor?: string | null
    perPage?: number
}

/** `GET /api/orders/cursor`: cursor flavor. Backs `OrdersFeed.vue`. */
export function fetchOrdersCursor(
    query: OrdersCursorQuery = {},
): Promise<CursorPaginated<Order>> {
    return apiGet<CursorPaginated<Order>>('/api/orders/cursor', {
        cursor: query.cursor,
        per_page: query.perPage,
    })
}
