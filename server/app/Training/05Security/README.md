# Exercise 05 — The security scanner's audition

**Tools on trial:** Opengrep (SAST across both stacks) and Betterleaks (secrets).
Also on trial, by their silence: every other gate in this repo passes both of these
bugs without complaint.

## The lesson

Two dangerous calls, one per stack:

- `server/app/Training/05Security/ReportExporter.php` — builds a shell command by
  string concatenation. A customer named `; rm -rf /` owns your container.
- `web/src/training/05-security/pluginRunner.ts` — `eval()` on a string. Whoever
  produced that string now runs with your app's privileges: tokens, DOM, fetch.

Both are correctly typed. Both would pass Larastan, vue-tsc, Pint, Prettier,
ESLint, and any test you'd think to write. **Only the security scanner objects.**

## Run it

```sh
pnpm run exercise -- N=05
```

Part (a) scans the two files. Part (b) has you plant a real-shaped AWS key pair
and watch the pre-commit hook refuse it — nothing reaches history.

## Fix it

Each file's `@FIXME` comment contains the exact safe replacement: a plain string
for PHP, a lookup table of known functions for TS. Delete the marked block, paste
the replacement, rerun. Done when Opengrep reports 0 findings.

## Honest limits — read this before voting to keep the tool

We tested Opengrep against bugs it did **not** catch at this version and ruleset:

- SQL injection via string-concatenated `DB::select(...)` in a Laravel controller
- XSS via `el.innerHTML = userInput`
- The same, with the tainted value passed through a second method first

The community ruleset catches *dangerous function usage* reliably; deep
**cross-function taint tracking** — following a request parameter into a sink two
calls away — is where scanner marketing outruns free-tier reality. Opengrep exists
precisely because Semgrep moved that capability behind a paywall, and Opengrep's
interfile analysis was still alpha at the version pinned here.

So the honest pitch for keeping it: it is a cheap, fast net for the *classic*
dangerous calls, and it costs one line in `make check`. It is not a substitute for
review, and it will not catch a clever injection. Vote accordingly.

---

**Next:** `pnpm run exercise -- N=06`, a bug that only exists because the app is fast.

`pnpm run learn` shows all six and which are green.
