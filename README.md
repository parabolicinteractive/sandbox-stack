# lb-starter

A containerized Laravel 13 + Vue 3 starter whose real product is the quality gates: every
commit is linted, scanned, and tested before it lands, and the exercises teach you why.
The widget-orders domain is a deliberately generic sample — delete it when real work begins.

## Quickstart

```sh
make up
```

| URL | What |
|---|---|
| http://localhost:8080 | The app (nginx routes `/api/*` to Laravel, everything else to the Vue SPA) |
| http://localhost:8080/horizon | Horizon — watch queued jobs get picked up |
| http://localhost:8025 | Mailpit — every email the app sends lands here |
| http://localhost:8080/gates | Live view of any `make page RUN=<target>` run — e.g. `make page RUN=check` mirrors the whole gate sweep to the browser, colors and verdict included |

`make help` lists everything else.

## The tools, one screen

| Question | Answered by |
|---|---|
| PHP format | Laravel Pint |
| PHP static analysis | Larastan level 5 |
| PHP dead code | `shipmonk-rnd/dead-code-detector` (PHPStan ext, Laravel-aware) |
| PHP complexity + quality score | PhpMetrics * |
| PHP unused/shadow Composer deps | `shipmonk/composer-dependency-analyser` (PHPStan ext) |
| PHP circular module dependencies | `Phauthentic/phpstan-rules` (PHPStan ext) |
| PHP architecture boundaries | Pest arch tests |
| PHP tests | Pest 5 |
| JS/TS format + lint | Prettier (+ Tailwind plugin), ESLint (+ Vue, Tailwind plugins) |
| TS types | `vue-tsc --noEmit` |
| Frontend dead code, cycles, complexity, boundaries, quality score | Fallow |
| Duplication, both stacks | jscpd |
| Security SAST, both stacks | Opengrep |
| Committed secrets | Betterleaks |
| Dependency CVEs | `composer audit`, `pnpm audit` |
| Frontend tests | Vitest |
| E2E | Pest browser plugin (Playwright) — `make check-e2e` |

\* The design doc specifies PHP Insights here; PhpMetrics is standing in (see
`api/composer.json`). Same job — complexity metrics and a backend quality score — swap back
to Insights when it installs cleanly on this stack.

Two speeds: **pre-commit** (Lefthook: Pint, Prettier, ESLint, Betterleaks on staged files,
in parallel) and **`make check`** (everything, full tree).

## The rules

- **Pre-commit stays under five seconds.** That budget is the reason the hook survives.
  If it ever gets slow, that's a bug — file it, don't delete the hook.
- **`git commit --no-verify` is sanctioned.** Sometimes you need to commit a known-red
  state. The deal: say so in your PR. A hook you can't bypass is a hook that gets deleted;
  a bypass you hide is a lie to your reviewers.
- **`@apply` is banned.** Reaching for it turns Tailwind back into the CSS you were
  escaping. Repetition means extract a Vue component, not a stylesheet rule.
- **Never `docker compose down -v`.** It destroys the database volume. Use `make reset`,
  which asks first.

## Exercises

Run in order: `make exercise N=01` … `N=04`. Each lives in `api/app/Training/<NN>-*` with
its own README.

| # | One line |
|---|---|
| 01 | A nullable deref (PHP) and a leaking `any` (TS) — the tools find both before anything runs |
| 02 | `>` where the business rule says `>=` — no gate catches it; only a test does. The case for TDD |
| 03 | The same logic pasted three ways in PHP, the same button classes pasted into three components — jscpd flags it, tests make the refactor safe |
| 04 | An N+1 and deep `OFFSET` pagination against 500k rows — correct is not fast; cursor vs offset |

## Layout

```
api/     Laravel API — Domain / Application / Http layering, enforced by a Pest arch test
spa/     Vue 3 + TypeScript SPA — Vite, Tailwind v4, TanStack Table + Query
docker/  Images and nginx config for the 7-service compose bundle
bin/     Helper scripts (exercise runner, etc.)
```
