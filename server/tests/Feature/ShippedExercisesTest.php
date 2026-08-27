<?php

/**
 * THE EXERCISES MUST SHIP BROKEN.
 *
 * This test exists because they twice did not: routine `git add -A` swept
 * in-progress exercise fixes (mine and the trainer's) into commits, and a
 * fresh clone would have handed the team five solved exercises and nothing
 * to learn. No gate noticed — `make check` is green either way, since the
 * training trees are excluded from every analyzer by design.
 *
 * So the planted defects get pinned here, in the MAIN suite, where a
 * solved-and-committed exercise turns this red immediately. The frontend
 * half is pinned by its twin, web/src/__tests__/shippedExercises.spec.ts —
 * the app container does not mount web/, so each stack guards its own.
 *
 * If you are deliberately retiring an exercise, delete its case here in the
 * same commit. If this fails and you did not mean to fix anything, run
 * `git diff` on the training trees — you are about to commit someone's
 * homework.
 */
function trainingFile(string $relative): string
{
    return file_get_contents(base_path($relative));
}

it('ships exercise 01 with both PHP defects planted', function (): void {
    $php = trainingFile('app/Training/01StaticAnalysis/StockReport.php');

    // BUG 1: lineTotal() dereferences a nullable Widget with no guard.
    expect($php)->toContain('return $this->formatCents($widget->unitPriceCents * $quantity);');
    // BUG 2: a formatted string handed to an int parameter.
    expect($php)->toContain('$this->formatCents(number_format(');
});

it('ships exercise 02 with the boundary bug planted', function (): void {
    expect(trainingFile('app/Training/02LogicBug/ReorderPolicy.php'))
        ->toContain('return $threshold > $stock;');
});

it('ships exercise 03 with three pasted copies', function (): void {
    expect(substr_count(trainingFile('app/Training/03NonDry/Availability.php'), '// --- DELETE FROM HERE'))
        ->toBe(3);
});

it('ships exercise 04 without the eager load', function (): void {
    $php = trainingFile('app/Training/04NPlusOne/SlowOrdersController.php');

    // The live query must NOT eager-load — that IS the exercise.
    expect($php)->toContain('$orders = Order::query()->latest');
    expect($php)->not->toContain("\$orders = Order::query()->with('lines.widget')");
});

it('ships exercise 05 with the dangerous shell call planted', function (): void {
    expect(trainingFile('app/Training/05Security/ReportExporter.php'))->toContain('shell_exec(');
});

it('ships exercise 06 with the state leak planted', function (): void {
    $php = trainingFile('app/Training/06StateLeak/CustomerContext.php');

    // BUG 1: request-derived state on a static, which outlives the request.
    expect($php)->toContain('private static ?string $email = null;');
    // BUG 2: written through self:: and memoized, so the first caller wins.
    expect($php)->toContain('self::$email ??= $email;');
});
