/**
 * TS flavor: a union of literal statuses + a provably exhaustive switch.
 * Same logic as order-status.js — read them side by side.
 */

// This is a *discriminated set of literals*, not `string`. Only these four
// spellings exist as far as the compiler is concerned.
export type OrderStatus = 'pending' | 'paid' | 'shipped' | 'cancelled'

export function nextAction(status: OrderStatus): string {
    switch (status) {
        case 'pending':
            return 'Collect payment'
        case 'paid':
            return 'Pick and pack the widgets'
        case 'shipped':
            return 'Send the tracking email'
        // Typo the case as 'canceled' (one l) and this file stops compiling:
        //   error TS2678: Type '"canceled"' is not comparable to type 'OrderStatus'.
        case 'cancelled':
            return 'Restock the widgets'
        default: {
            // OPTIONAL — skip this block on a first read. The example above
            // stands on its own and nothing else here depends on this.
            //
            // Every case is handled above, so by the time execution could
            // reach here there is nothing left `status` could be. Add
            // 'refunded' to the union without adding a case and this line
            // stops compiling, which is the compiler walking you to every
            // switch statement that now needs updating.
            const unhandled: never = status
            return unhandled
        }
    }
}
