/**
 * EXERCISE 01 (TypeScript half) — the tool finds it before you run anything.
 *
 * This module has two bugs the compiler catches, and one it deliberately
 * CANNOT catch — the explicit `any`, which switches type checking off for
 * everything it touches. Run `pnpm run exercise -- N=01` and vue-tsc points at the
 * two catchable lines without the code ever executing.
 *
 * The walkthrough lives in server/app/Training/01StaticAnalysis/README.md —
 * one README covers both halves of this exercise.
 */

export interface PriceRow {
    sku: string
    unitPriceCents: number
    quantity: number
}

/**
 * BUG 1 — implicit `any`.
 *
 * `rows` has no type, so under `strict` the compiler refuses to guess.
 * Without the annotation nothing about this function is checked: pass it a
 * string, a number, anything — every caller compiles, and the first
 * evidence of the mistake is `undefined` arithmetic (NaN) in production.
 */
// @FIXME: annotate the parameter — change the line below to
//   export function totalCents(rows: PriceRow[]) {
// TS7006 disappears and every caller is checked from then on.
export function totalCents(rows) {
    return rows.reduce(
        (sum: number, row: PriceRow) => sum + row.unitPriceCents * row.quantity,
        0,
    )
}

export function formatCents(cents: number): string {
    return `$${(cents / 100).toFixed(2)}`
}

/**
 * BUG 2 — wrong argument type.
 *
 * formatCents() wants integer cents; this hands it an already-formatted
 * string. Plain JavaScript would coerce and render "$0.20" (yes, really:
 * '19.99' / 100 → 0.1999). The compiler rejects it now instead.
 */
// @FIXME: pass integer cents, not a formatted string — change to
//   export const exampleLabel = formatCents(1999)
// TS2345 disappears and the "$0.20" coercion bug becomes impossible.
export const exampleLabel = formatCents('19.99')

/**
 * NOT A COMPILE ERROR — and that is the lesson's second half.
 *
 * An explicit `any` is legal under `strict`. But it LEAKS: `payload` came
 * from JSON.parse (which returns `any`), and assigning it into a typed
 * array is accepted without a single check. If the API ever renames a
 * field, this line still compiles and the table renders blanks. The fix is
 * a boundary type (or a parser like zod) where `any` enters the program —
 * see the README's "step 3".
 */
// @FIXME (nothing to chase — no compiler error exists for this one): give
// the boundary a type instead of `any`:
//   const payload: PriceRow[] = JSON.parse(...)
// That is the whole edit. Checking the shape at runtime is a further step a
// real project would take, and it is out of scope here.
const payload: PriceRow[] = JSON.parse(
    '[{"sku":"WID-001","unitPriceCents":1999,"quantity":2}]',
)
export const rows: PriceRow[] = payload
