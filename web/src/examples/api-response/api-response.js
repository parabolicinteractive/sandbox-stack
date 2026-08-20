/**
 * JS flavor: the response is whatever you remember it being.
 * Same logic as server-response.ts — read them side by side.
 * This file contains a shipped bug. Find it.
 */

export function pagesRemaining(response) {
    // The bug: Laravel serializes snake_case (last_page), but nothing checks
    // property access on an untyped object. `response.meta.lastPage` is
    // undefined, and `undefined - 3` is NaN.
    //
    // NaN doesn't throw. It flows through your math, renders as "NaN more
    // pages" in the footer, and every comparison against it is false — so
    // `if (pagesRemaining(r) > 0)` quietly never shows the Next button.
    return response.meta.lastPage - response.meta.current_page
}
