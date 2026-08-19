/**
 * TS flavor: numbers stay numbers, typos don't compile.
 * Same logic as reorder-threshold.js — read them side by side.
 */

export interface ReorderForm {
    onHand: string // form inputs are ALWAYS strings — the type says so
    reorderAt: string
    buffer: string
}

export function reorderQuantity(
    onHand: number,
    reorderAt: number,
    buffer: number,
): number {
    if (onHand > reorderAt) return 0
    return reorderAt - onHand + buffer
}

export function quantityFromForm(form: ReorderForm): number {
    // Pass the raw strings through and it does not compile:
    //   reorderQuantity(form.onHand, form.reorderAt, form.buffer)
    //   error TS2345: Argument of type 'string' is not assignable to
    //   parameter of type 'number'.
    //
    // And the typo from the JS twin can't happen either:
    //   Number(form.bufer)
    //   error TS2551: Property 'bufer' does not exist on type 'ReorderForm'.
    //   Did you mean 'buffer'?
    //
    // So the string→number conversion happens exactly once, at the boundary:
    return reorderQuantity(
        Number(form.onHand),
        Number(form.reorderAt),
        Number(form.buffer),
    )
}
