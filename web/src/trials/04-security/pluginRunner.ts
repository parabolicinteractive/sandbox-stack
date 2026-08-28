/**
 * EXERCISE 05 (frontend half): the security scanner's audition.
 *
 * A "plugin system" that runs configuration as code. Ships in more apps
 * than anyone admits. eval() gives whatever produced that string the same
 * privileges as your app: session tokens, DOM, fetch, everything.
 *
 * @FIXME: replace the eval below with a lookup that can only ever run
 * code you wrote. Delete the marked block and use:
 *
 *   const PLUGINS: Record<string, () => string> = {
 *     greet: () => 'hello',
 *     version: () => '1.0.0',
 *   }
 *   export function runPlugin(name: string): string {
 *     return PLUGINS[name]?.() ?? 'unknown plugin'
 *   }
 *
 * Then rerun `pnpm run exercise -- N=04`.
 */
export function runPlugin(source: string): string {
    // --- DELETE FROM HERE (arbitrary code execution) ---
    // No eslint directive here on purpose. This config does not enable
    // no-eval, and a disable comment for a rule nobody turned on is dead
    // weight that ESLint itself reports. Opengrep is what objects to this
    // line, which is the entire argument of exercise 05.
    return String(eval(source))
    // --- TO HERE ---
}
