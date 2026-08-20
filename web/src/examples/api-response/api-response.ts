/**
 * TS flavor: a generic Paginated<T> makes meta access checked.
 * Same logic as server-response.js — read them side by side.
 *
 * The real Paginated<T> lives in src/api/client.ts; a trimmed copy is
 * declared here so the pair stays self-contained and line-for-line.
 */

export interface Paginated<T> {
    data: T[]
    meta: {
        current_page: number
        last_page: number
        per_page: number
        total: number
    }
}

export interface Widget {
    id: number
    name: string
}

export function pagesRemaining(response: Paginated<Widget>): number {
    // Laravel serializes snake_case. Reach for the camelCase spelling and the
    // compiler stops you — with the fix in the message:
    //   error TS2551: Property 'lastPage' does not exist on type
    //   '{ current_page: number; last_page: number; ... }'.
    //   Did you mean 'last_page'?
    return response.meta.last_page - response.meta.current_page
}
