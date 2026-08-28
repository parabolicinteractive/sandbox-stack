/**
 * TS flavor: a generic Paginated<T> makes meta access checked.
 * Same logic as api-response.js — read them side by side.
 *
 * The real Paginated<T> lives in src/api/client.ts; a trimmed copy is
 * declared here so the pair stays self-contained and line-for-line.
 */

// The angle brackets are a parameter. Exactly the idea you already use with
// functions, except it takes a TYPE rather than a value:
//
//     function repeat(word)      `word` is a hole you fill with a value
//     interface Paginated<T>     `T` is a hole you fill with a type
//
// So this declares the envelope once, with a hole where the payload goes.
// `T[]` means "an array of whatever T turned out to be" — the `[]` suffix is
// just how TypeScript spells "array of".
//
// `T` is only a convention, short for Type. `Paginated<Item>` reads the same
// to the compiler; there is nothing special about the letter.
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

// `Paginated<Widget>` fills the hole: a page of widgets, so `data` is
// `Widget[]` here. `Paginated<Order>` would be a page of orders, checked just
// as closely, without a second interface being written. Declaring the envelope
// once and reusing it for every endpoint is the whole return on the brackets.
export function pagesRemaining(response: Paginated<Widget>): number {
    // Laravel serializes snake_case. Reach for the camelCase spelling and the
    // compiler stops you — with the fix in the message:
    //   error TS2551: Property 'lastPage' does not exist on type
    //   '{ current_page: number; last_page: number; ... }'.
    //   Did you mean 'last_page'?
    return response.meta.last_page - response.meta.current_page
}
