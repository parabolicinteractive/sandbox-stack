import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

/**
 * THE EXERCISES MUST SHIP BROKEN — frontend half.
 *
 * Twin of server/tests/Feature/ShippedExercisesTest.php; see the long note
 * there for why this exists (routine `git add -A` twice swept in-progress
 * exercise fixes into commits, and no gate noticed, because the training
 * trees are excluded from every analyzer by design).
 */
const read = (rel: string) =>
    readFileSync(resolve(import.meta.dirname, '..', 'src', rel), 'utf8')

describe('shipped exercise state', () => {
    it('ships exercise 01 with both TypeScript defects planted', () => {
        const ts = read('training/01-static-analysis/priceReport.ts')
        expect(ts).toContain('export function totalCents(rows) {') // implicit any
        expect(ts).toContain("formatCents('19.99')") // wrong argument type
    })

    it('ships exercise 03 with the pasted markup in all three buttons', () => {
        for (const button of [
            'SubmitOrderButton',
            'CancelOrderButton',
            'ReorderWidgetButton',
        ]) {
            expect(read(`training/03-non-dry/${button}.vue`)).toMatch(
                /^\s*<button\s*$/m,
            )
        }
    })

    it('ships exercise 05 with the eval planted', () => {
        expect(read('training/05-security/pluginRunner.ts')).toContain(
            'eval(source)',
        )
    })
})
