<?php

declare(strict_types=1);

namespace App\Training\Security05;

/**
 * EXERCISE 05 (backend half) — the security scanner's audition.
 *
 * This class exports a report by shelling out. It works. Tests would pass.
 * Pint is happy, Larastan is happy — the types are all correct. And it is
 * a remote code execution waiting for its first customer named
 * `; rm -rf /`.
 *
 * @FIXME — replace the shell call below with PHP that cannot execute
 * anything. The whole method becomes:
 *
 *     return "report for {$name}";
 *
 * (In a real app: use a PHP library, or if you MUST shell out, use
 * Symfony\Component\Process\Process with an ARRAY of arguments — it never
 * builds a shell string, so injection has nowhere to live.)
 *
 * Then rerun `pnpm run exercise -- N=05`.
 */
final class ReportExporter
{
    public function export(string $name): string
    {
        // --- DELETE FROM HERE (the injectable shell call) ---
        return (string) shell_exec('generate-report '.$name);
        // --- TO HERE ---
    }
}
