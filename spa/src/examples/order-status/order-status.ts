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
            // The exhaustiveness proof. Every member handled above narrows `status`
            // to `never` here, so this assignment compiles. Add 'refunded' to the
            // union without a case and you get:
            //   error TS2322: Type 'string' is not assignable to type 'never'.
            // The compiler walks you to every switch that needs updating.
            const unhandled: never = status
            return unhandled
        }
    }
}
