<?php

declare(strict_types=1);

/**
 * Render PhpMetrics' summary JSON as a compact console block (bin/score.sh).
 *
 * Reads the JSON on stdin and runs in the `tools` container, which carries the
 * same PHP as the app. PHP rather than Python so that scoring the codebase
 * needs no interpreter the rest of the stack does not already have.
 */
$raw = stream_get_contents(STDIN);

if ($raw === false || trim($raw) === '') {
    fwrite(STDERR, "  No PhpMetrics output. Is the app container running?\n");
    exit(1);
}

$report = json_decode($raw, true);

if (! is_array($report)) {
    fwrite(STDERR, "  PhpMetrics returned something that is not JSON.\n");
    exit(1);
}

/** Missing keys read as `?` rather than crashing a report that never fails a build. */
$at = static function (string $group, string $key) use ($report): string {
    $value = $report[$group][$key] ?? null;

    return is_scalar($value) ? (string) $value : '?';
};

printf(
    "  Logical LOC: %s   lines/method: %s   comment weight: %s\n",
    $at('LOC', 'logicalLinesOfCode'),
    $at('LOC', 'logicalLinesByMethod'),
    $at('LOC', 'avgCommentWeight'),
);

printf(
    "  Cyclomatic complexity/class: %s   difficulty: %s   rel. system complexity: %s\n",
    $at('Complexity', 'avgCyclomaticComplexityByClass'),
    $at('Complexity', 'avgDifficulty'),
    $at('Complexity', 'avgRelativeSystemComplexity'),
);

printf(
    "  Coupling: afferent %s / efferent %s   instability: %s\n",
    $at('Coupling', 'avgAfferentCoupling'),
    $at('Coupling', 'avgEfferentCoupling'),
    $at('Coupling', 'avgInstability'),
);

printf(
    "  Predicted bugs/class: %s   defects/class: %s\n",
    $at('Bugs', 'avgBugsByClass'),
    $at('Bugs', 'avgDefectsByClass'),
);

printf(
    "  Violations: %s critical · %s error · %s warning · %s info\n",
    $at('Violations', 'critical'),
    $at('Violations', 'error'),
    $at('Violations', 'warning'),
    $at('Violations', 'information'),
);

echo "  Full interactive report: server/.phpmetrics/index.html\n";
