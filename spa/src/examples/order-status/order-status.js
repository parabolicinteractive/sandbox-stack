/**
 * JS flavor: stringly-typed status. Same logic as order-status.ts —
 * read them side by side. This file contains a shipped bug. Find it.
 */

export function nextAction(status) {
    switch (status) {
        case 'pending':
            return 'Collect payment'
        case 'paid':
            return 'Pick and pack the widgets'
        case 'shipped':
            return 'Send the tracking email'
        // The bug: the API says 'cancelled' (two l's). This case never matches.
        // No tool complains — 'canceled' is a perfectly valid string.
        case 'canceled':
            return 'Restock the widgets'
        default:
            // Every cancelled order lands here and the UI renders "undefined".
            // Nothing throws. You find out from a support ticket.
            return undefined
    }
}
