/**
 * JS flavor: everything is whatever it happens to be at runtime.
 * Same logic as reorder-threshold.ts — read them side by side.
 * This file contains a shipped bug. Find it.
 */

export function reorderQuantity(onHand, reorderAt, buffer) {
    if (onHand > reorderAt) return 0
    return reorderAt - onHand + buffer
}

export function quantityFromForm(form) {
    // The bug: `form.bufer` is a typo for `form.buffer`. Reading a property
    // that doesn't exist is not an error in JS — it's `undefined`.
    //
    // So: 10 - 3 + undefined === NaN. Silently. The purchase order prints
    // "order NaN widgets", and no stack trace ever points at this line.
    return reorderQuantity(
        Number(form.onHand),
        Number(form.reorderAt),
        form.bufer,
    )
}
