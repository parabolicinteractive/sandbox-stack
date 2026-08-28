# Chronicle Laravel/Vue Starter — Design

**Date:** 2026-08-17
**Status:** Design agreed, not yet built
**Author:** Carl Combs + Claude

## Purpose

A containerized Laravel + Vue sandbox-stack that the team can run and learn from. Two goals,
in priority order:

1. **Teach automated quality gates and test-driven development.** The team already knows
   Docker and Vue. They have never had a linter block a commit, and they write tests after
   the code, if at all. Everything else in this template is plumbing that should be
   invisible.
2. **Become a reusable Chronicle sandbox-stack.** Build it to be kept, but accept it may be
   thrown away. That means no client domain code — a generic sample domain only, so the
   sandbox-stack does not rot when any one project's model changes.

## Non-goals

Not a client-project skeleton. Not a production deployment artifact. Not an exhaustive tour of the
Laravel ecosystem.

## Decisions

| Question | Decision | Why |
|---|---|---|
| Frontend wiring | Separate Vue SPA + REST/JSON API | Floor scanners and other clients may hit the same API later |
| Vue style | SFCs, `<script setup>`, Composition API | Current standard |
| TypeScript | Yes, with paired vanilla-JS samples | One dev is new to TS; show the high-value differences side by side |
| PHP tests | Pest 5 | Reads like English; lowers the barrier to writing tests first |
| Static analysis | Larastan level 8 | Ratcheted from 5 on 2026-08-27: levels 6 and 7 were already clean, and 8 needed one nullable guard |
| Backend architecture | Disciplined event-driven | Actions decide synchronously, events announce facts, jobs do side effects |
| Queue | Redis 8 + Horizon | Horizon's dashboard is the best visual in the demo. Valkey evaluated and reverted 2026-08-21 — see below |
| REST tooling | `spatie/laravel-query-builder` + API Resources | 32.66M downloads, v7 shipped March 2026. Orion has no comparable 2026 adoption evidence |
| Pagination | Both offset and cursor, documented in comments | Perf difference is a UX commitment, not just a knob |
| Frontend table | TanStack Table (`manualPagination`) + TanStack Query | Headless, consumes the API rather than replacing it |
| Styling | Tailwind CSS v4 via `@tailwindcss/vite` | CSS-first config, first-party Vite plugin, no `tailwind.config.js` |
| E2E | Pest browser plugin + Playwright | Pest's plugin is built on Playwright; not really a choice, and it is the right tool anyway |
| Containers | 7 services, one Compose project | Mirrors production; the worker must be visible |
| Sample domain | Widget orders and inventory | Generic, universally understood, structurally rich enough for all four exercises |

### Rejected

- **PostgREST.** Its writes bypass Eloquent, so no model events, no domain events, no jobs
  dispatched — invisible to the architecture chosen here. Its business rules would live in
  PL/pgSQL where PHPStan, Pest, and the pre-commit hook cannot see them. Defensible someday
  for read-only reporting over projection views; never for writes.
- **Laravel Orion.** Adoption evidence is thin, and its magic resists customization exactly
  where real project requirements get strange.
- **Event sourcing / CQRS.** A 6–12 month team learning curve for a sandbox-stack the team
  needs to extend next week.
- **Biome.** Partial `.vue` SFC support; will not lint `<template>` properly. Revisit in a year.
- **Inertia.** Ruled out by the SPA + API decision.
- **Rector, Kubernetes, multi-stage production Dockerfiles.** Not needed yet.
- **SonarQube.** Community Build has no branch analysis, no pull request decoration, and
  **no taint analysis** — so it cannot gate a PR, and its security value is paywalled.
  Developer Edition is ~$2,500/year for 100K LOC. It is also a slow dashboard loop rather
  than a gate, a fourth static analyzer overlapping three you already have, and a 2–4GB Java
  server plus its own database. Its real value is trend aggregation across a portfolio;
  revisit when several projects exist and want one dashboard.
- **phpcpd-next.** Considered and rejected on adoption: 34 stars, 0 forks, 4 commits.
  jscpd covers PHP and is two orders of magnitude more used.
- **Deptrac and PHPat.** Pest ships architecture testing natively; neither earns a place in
  the toolchain until the layer graph outgrows three layers. `qossmic/deptrac` is also
  abandoned on Packagist.
- **Psalm.** Would have been added for interprocedural PHP taint; Opengrep provides that
  free, so a second PHP analyzer is unnecessary.
- **Semgrep OSS.** Superseded by Opengrep, which restores the cross-function taint Semgrep
  paywalled and is not controlled by a single vendor with a demonstrated willingness to
  relicense.
- **CodeQL / GitHub Advanced Security.** CodeQL does not support PHP. GHAS also bills
  $30/committer/month for Code Security plus $19 for Secret Protection.

## Container architecture

Compose project name `sandbox-stack`, set via top-level `name:` in `compose.yaml`. That single
line is what makes Docker Desktop render the services as one collapsible group.

| Service | Image | Job |
|---|---|---|
| `app` | custom FrankenPHP php8.4 | Laravel in Octane worker mode. Also the bundle's front door: routes `/api` and `/horizon` to the PHP worker, `/gates` to the gate viewer, the rest to `web`. The only writer to Postgres |
| `web` | node:22-alpine | Vite dev server, Vue 3 + TS |
| `db` | postgres:17-alpine | Named volume `pgdata` |
| `valkey` | valkey/valkey:9-alpine | Queue and cache |
| `horizon` | same image as `app` | Queue worker, deliberately separate |
| `mailpit` | axllent/mailpit | Catches mail from queued jobs |

**Persistence.** `pgdata` is a named volume. It survives reboots, `restart`, and
`docker compose down`. Only `docker compose down -v` destroys it. Ship a `make reset`
target so nobody types the raw command by accident.

**Why `horizon` is not supervisor'd into `app`.** The demo depends on watching a request
return in 40ms, then watching Horizon pick the job up and Mailpit light up. Hidden inside
the app container, async becomes an abstraction taken on faith.

## Quality gates

Two speeds. Pre-commit must stay under five seconds or the team will delete it.

**Pre-commit** (Lefthook, staged files only, run in parallel): Pint, Prettier, ESLint, and
Betterleaks with async validation **disabled** — see below.

**Runner: Lefthook, not husky + lint-staged.** A maintenance audit on 2026-08-18 found husky
152 days without a push — the stalest dependency in the stack — against Lefthook at 8,664
stars and pushed the previous day. Lefthook is a single Go binary, so no Node sits in the
hook path of a repo where half the team is PHP-first; its built-in staged-file globbing
makes `lint-staged` unnecessary, removing two npm packages; and it runs hooks in **parallel**,
which is what actually buys the five-second budget this template depends on.

**`make check`** (full tree):

| Gate | Tool |
|---|---|
| PHP format | Laravel Pint |
| PHP static analysis | Larastan level 8 |
| PHP dead code | `shipmonk-rnd/dead-code-detector` *(PHPStan ext)* |
| PHP complexity + quality score | PhpMetrics 3 *(see build deviation below)* |
| PHP unused/shadow Composer deps | `shipmonk/composer-dependency-analyser` *(PHPStan ext)* |
| PHP circular module dependencies | `Phauthentic/phpstan-rules` *(PHPStan ext)* |
| PHP architecture boundaries | Pest arch tests |
| PHP tests | Pest 5 |
| JS/TS format, lint | Prettier + `prettier-plugin-tailwindcss`, ESLint + `eslint-plugin-vue` + `eslint-plugin-tailwindcss` |
| TS types | `vue-tsc --noEmit` |
| Dead code, circular deps, complexity, boundaries | Fallow |
| Quality score, both stacks | PhpMetrics (`server/`), `fallow health` (`web/`) |
| Duplication, both stacks | jscpd |
| Security SAST, both stacks | Opengrep |
| Committed secrets | Betterleaks |
| Dependency CVEs | `composer audit`, `pnpm audit` |
| Frontend tests | Vitest |

**`make check-e2e`**: Pest browser tests via Playwright.

`git commit --no-verify` is documented on day one as the deliberate escape hatch, paired
with the social rule that bypassing it gets mentioned in the PR. A hook that cannot be
bypassed is a hook that gets deleted.

### Tooling

- **Fallow** (`fallow-rs/fallow`) — Rust, MIT, 4.3k stars. Unused code, circular
  dependencies, complexity hotspots, and architecture boundaries for JS/TS/CSS and Vue SFCs.
  Also the **frontend quality score**: `fallow health` emits letter grades (A ≥85, B 70–84,
  C 55–69, D 40–54, F below 40) and hotspots scored as
  `normalized_churn × normalized_complexity × 100`. The churn weighting is the valuable
  part — static complexity alone flags a gnarly parser nobody has touched in two years,
  while churn-weighted complexity flags the file the team fights every sprint. Outputs JSON,
  SARIF, CodeClimate, and markdown.
  Extracts `<script>` and scans `<template>` for references, so template-only imports are
  seen. Ships boundary presets: `bulletproof`, `layered`, `hexagonal`, `feature-sliced`.
  Its duplication detector is **not** used — jscpd owns that question for both stacks, so
  two tools never disagree about it.
- **PHPStan extensions.** Larastan is itself a PHPStan extension, so the whole PHP analysis
  layer composes into one `phpstan.neon` and one pass. No extra binaries, no extra gate.

  - `shipmonk-rnd/dead-code-detector` (502★, 27 forks) — unused methods, constants,
    properties, and enum cases; transitively dead members; code used only in tests; dead
    cycles. Ships an auto-removal error format. **Its value is that it is Laravel-aware** —
    naive dead-code analysis flags every controller method as unused because routes
    reference them by string. This one understands routes, auto-discovered listeners,
    scheduled jobs, gates and policies, commands, jobs, providers, middleware,
    notifications, and Eloquent models, observers, factories, seeders, and migrations.
  - **PHP Insights** — complexity *and* the backend quality score. 5,629 stars, 7.4 years,
    actively maintained; written by Nuno Maduro, who also wrote Pest, so it is
    ecosystem-native. Reports percentage scores across **Code, Complexity, Architecture,
    and Style**. Not a PHPStan extension — it runs as its own command — but it subsumes what
    a dedicated complexity rule would provide.

    Replaces `tomasvotruba/cognitive-complexity`, which the 2026-08-18 audit rejected:
    166 stars, 3 contributors, **no GitHub releases at all**, 71 days since last push.

    **Set the failure thresholds generously at first.** Scoring tools are the ones that can
    bury a team in findings on day one, and a noisy gate is a deleted gate. Start by
    recording the score without failing the build; ratchet the minimum up once it is stable.
  - `shipmonk/composer-dependency-analyser` — unused, shadow, and misplaced Composer
    dependencies. Has a PHPStan wrapper so it runs in the same pass.

  - `Phauthentic/phpstan-rules` — `CircularModuleDependencyRule`, for cycles between *live*
    modules (`Module A → Module B → Module C → Module A`), reported with the full cycle
    path. The dead-code detector finds *dead* cycles, which is a different thing; this
    closes that gap. Configured with a single `baseNamespace` argument:

    ```yaml
    -
        class: Phauthentic\PHPStanRules\Architecture\CircularModuleDependencyRule
        arguments:
            baseNamespace: 'App\Domain'
        tags:
            - phpstan.rules.rule
    ```

    **Adoption risk, recorded deliberately:** 2 stars, 2 forks, 63 commits, single
    maintainer. This is a weaker adoption profile than tools rejected elsewhere in this
    document, and it is included anyway because the *cost of abandonment* is bounded rather
    than because the project is well-supported. It is one PHPStan rule behind a documented,
    stable interface — if it breaks on a PHPStan upgrade, fork it, reimplement it, or delete
    the line and return to an accepted gap. Contrast phpcpd-next, which would have been the
    sole duplication detector with no fallback. The package also ships 19 architecture rules
    and 4 clean-code rules total (nesting depth, forbidden `else`, argument limits) that are
    plausible ratchets later.

    Worth noting where this earns its place: the rule is module-oriented, so it pays off
    on any project built as independent modules. `App\Domain\Orders → App\Domain\Inventory →
    App\Domain\Orders` is exactly what it catches.

- **Pest arch tests** — Fallow's PHP counterpart, and not a separate tool. Pest ships
  architecture testing natively: `toUse()`, `toUseNothing()`, `toBeUsed()`, `toBeUsedIn()`,
  `toOnlyUse()`, `toOnlyBeUsedIn()`. Rules live beside the other tests, run in the same
  suite, and fail in the same output format. In a template whose thesis is TDD, making
  architecture something you *test* rather than something a fourth linter checks is the
  better lesson.

  Considered and rejected: **Deptrac** (the widely-cited `qossmic/deptrac` is abandoned on
  Packagist, redirecting to `deptrac/deptrac`; either way it adds a binary and a YAML
  dialect) and **PHPat** (a PHPStan extension, so no new binary — the right escalation if
  the layer graph ever outgrows `Http → Application → Domain`, but unnecessary now).
- **jscpd** — all duplication detection, both stacks. 5,500+ stars, 700k+ weekly npm
  downloads, 223 languages including PHP. v5 is a Rust engine, 24–37x faster than v4, with
  prebuilt binaries and no Node runtime dependency. v4.1.0 added an MCP server and an Agent
  Skill, matching the agent-forward posture of `fallow-mcp` and `pest-plugin-agent`. One
  tool and one config covers PHP, TS, Vue, and CSS.

  Fallow's claim of being 20–33x faster than jscpd predates the v5 Rust rewrite and should
  be treated as stale.

- **Opengrep** — security SAST for both stacks. LGPL-2.1, 3,000 stars, 247 forks. Forked
  from Semgrep CE in January 2025 by a consortium of 10+ AppSec vendors (Aikido, Arnica,
  Amplify, Endor Labs, Jit, Kodem, Legit, Mobb, Orca, Phoenix Security) after Semgrep moved
  cross-function taint analysis behind its commercial tier. Opengrep restores it free:
  inter-method taint flow, constructor and field assignment tracking, higher-order function
  support across 12 languages. **PHP 7.1–8.4 explicitly supported.** Fully backward
  compatible with Semgrep's rule format, JSON, and SARIF output, so existing community
  rules, custom YAML, and third-party packs run unmodified.

  *Licensing note:* Semgrep-maintained rules ship under the proprietary Semgrep Rules
  License, which restricts use in commercial, SaaS, or competing products. Running them
  internally against your own code is the ordinary case and not the clause's target, but
  Opengrep's own rule sets and third-party packs avoid the question if anyone objects.

- **Tailwind CSS v4** (97k stars, MIT) with two companions:

  - `prettier-plugin-tailwindcss` — first-party, sorts class names into a canonical order.
    **Effectively mandatory for a team template.** Without it every touched element produces
    diff noise and reviewers argue about class ordering. Zero-config; rides the Prettier
    already running in pre-commit.
  - `eslint-plugin-tailwindcss` — contradicting classes (`px-2 px-4`), invalid class names,
    arbitrary values that should be scale tokens.

  v4 is **CSS-first**: `@import "tailwindcss"` plus an `@theme` block, no
  `tailwind.config.js`. Use the first-party `@tailwindcss/vite` plugin rather than the
  PostCSS path — faster, and one less config file.

  This also gives **Fallow's design-system drift detection** a purpose it previously lacked:
  `w-[13px]` instead of a scale token, a one-off hex instead of a theme color. That is the
  Tailwind failure mode and it is now gated.

  **Document up front that `@apply` is not the answer to repetition.** A team new to
  Tailwind reaches for it to make the code feel like CSS again, and ends up with a
  stylesheet full of `@apply` — reinventing exactly the CSS they were escaping. Tailwind's
  own docs discourage it; the answer is component extraction.

- **Betterleaks** — committed-secret detection. MIT, 1.7k stars, 125 forks. Built by Zachary
  Rice, the original author of Gitleaks, launched February 2026, sponsored by Aikido
  Security with Rice retaining ownership. Puts a machine behind the credential rule
  the README states only in prose.

  Chosen over **gitleaks** because it is a **drop-in replacement** — backwards-compatible
  config files and CLI flags — so switching and un-switching both cost nothing. At six
  months old it has no track record; it is included because the risk is nearly free, not
  because the project is proven. If it stalls, swap the binary name back to gitleaks.

  Its differentiator is **async secret validation**: an HTTP request confirming whether a
  detected key is actually live. False positives are the primary reason teams disable secret
  scanners, so this directly serves the goal of the hook surviving contact with the team.

  **Configure validation off in pre-commit, on in `make check` and CI.** Network calls are
  fatal to the five-second pre-commit budget and fail offline. Fast pattern-match locally,
  thorough validated scan before code leaves the machine.

  *Concentration risk:* Aikido Security backs Betterleaks and also sits in the Opengrep
  consortium. Two security tools tracing to one sponsor's continued interest. Mitigated by
  Opengrep having nine other vendor backers and Betterleaks being MIT with Rice as owner,
  but recorded so it is not discovered by surprise.

- **`composer audit` and `npm audit`** — dependency CVEs. Both built into tooling already
  present; zero new installs.

## Backend layering

```
app/
  Domain/Orders/
    Models/  Actions/  Events/  DataTransferObjects/
  Application/
    Listeners/  Jobs/
  Http/
    Controllers/Api/  Resources/  Requests/
```

A Pest arch test enforces `Http` → `Application` → `Domain` and nothing backwards. A
`Domain` class importing a controller fails the suite:

```php
arch('domain never reaches upward')
    ->expect('App\Domain')
    ->not->toUse(['App\Http', 'App\Application']);
```

House rule: **Actions decide, events announce facts (past tense), jobs do work.** Decision
logic stays synchronous and pure, so it stays deterministic — the concern
a determinism guarantee is still being worked through — a real concern on any
project where async ordering meets a promise about reproducible results.

Note for the team: a project may separately choose polling over events at an EXTERNAL
integration boundary
a project may separately choose polling over events at an EXTERNAL integration boundary.
That is not a decision against internal events, and should not be misread as one.

## Exercises

Numbered directories under `app/Training/`, all present on `main`, each with a README
stating what to change and what to expect. Deleted wholesale before real work begins.

| # | Defect | Caught by | Lesson |
|---|---|---|---|
| 01 | Nullable deref in PHP; `any` leaking in TS | Larastan, `vue-tsc` | The tool finds it before you run anything |
| 02 | Reorder threshold uses `>` where it needs `>=` | Only a test | Gates are not enough — the case for TDD |
| 03 | Stock-availability calc copy-pasted three ways in PHP; the same twelve-class Tailwind button string pasted into three Vue components | jscpd, Pest arch test, Fallow | Refactor safely because tests hold the line. Both stacks, and the frontend half is the most recognizable non-DRY smell in modern UI work |
| 04 | N+1 on order lines; `OFFSET` at depth | Debugbar, `assertQueryCount`, 500k-row seeder | Correct is not fast; cursor vs offset, tradeoffs in comments |

Exercise 04 background: PostgreSQL must sequentially scan and discard every prior row for a
large `OFFSET`. Reported real-world figures run 5ms on page 1 to roughly 800ms by page 500
on multi-million-row tables. `cursorPaginate()` emits `WHERE id > ?` against an index
instead. The cost is that cursor pagination cannot show page numbers or a total count.

## Agent integration

None. This stack ships no agent tooling, and that is a decision rather than an omission.

The subject here is quality gates and the exercises that argue for them. Agent tooling is
a separate question with its own disagreements, and bundling it into the training stack
puts an unrelated argument in front of the one being made. A team that has not agreed on
agents yet should not have to litigate that to evaluate Pint.

Removed accordingly: `pestphp/pest-plugin-agent`, `laravel/pao` and its `agent-detector`
dependency (both arrived with the Laravel skeleton rather than by choice), and the
`.mcp.json` carrying `fallow-mcp` and Chrome DevTools MCP. Laravel Boost was never
installed.

`fallow guard <file>` still exists as a Fallow subcommand for anyone who wants it; nothing
in the repo calls it. The question belongs to the real local brand stack.

## Maintenance audit — 2026-08-18

Run before implementation, after three tools were recommended and then found dead or
unloved. Metrics from the GitHub API.

| Tool | Stars | Age | Contributors | Top-1 share | Last push | Verdict |
|---|---|---|---|---|---|---|
| Opengrep | 2,965 | 1.7y | 100+ | 28% | 0d | Healthiest in the stack |
| Pest | 11,666 | 6.4y | — | — | 2d | Safe |
| Larastan | 6,490 | 8.1y | — | — | 7d | Safe |
| jscpd | 6,017 | 13.2y | — | — | 0d | Safe |
| PHP Insights | 5,629 | 7.4y | — | — | 14d | Safe |
| Lefthook | 8,664 | 7.5y | — | — | 1d | Safe |
| Laravel Boost | 3,581 | 1.1y | 100+ | 43% | 0d | Safe |
| `dead-code-detector` | 502 | 2.7y | 21 | 83% | 11d | Fine; org-backed, 47 releases |
| Betterleaks | 1,712 | 0.5y | 25 | 81% | 0d | Young; drop-in, so reversible |
| Fallow | 4,348 | **0.4y** | 31 | **89%** | 0d | Accepted bet — see below |
| `composer-dependency-analyser` | 625 | 2.6y | 10 | 87% | 7d | Last *release* 2025-11-25 |
| `Phauthentic/phpstan-rules` | **2** | 1.4y | **1** | **100%** | **115d** | Accepted; bounded downside |

**Fallow is an informed bet, not an oversight.** 4,348 stars and 100 releases inside five
months is an exceptional trajectory, and it shipped code the day of the audit. But 89% of
commits from one contributor is the honest read: one person moving very fast. Fallow carries
four cells in the coverage matrix and, unlike Betterleaks, has no drop-in successor to swap
to. Accepted deliberately.

**Rejected by this audit:** `tomasvotruba/cognitive-complexity` — 166 stars, 3 contributors,
no GitHub releases, 71 days stale. Replaced by PHP Insights, which also supplies the backend
quality score. **husky** — 152 days without a push, the stalest dependency in the stack.
Replaced by Lefthook.

**Also evaluated and rejected: Qlty.** A single A–F maintainability grade across PHP and
JS/TS, computed from cyclomatic and cognitive complexity, duplication, length, and coupling.
3,119 stars, active. Rejected because it is Business Source License 1.1 rather than open
source, and because it bundles 70+ tools in order to *be* the linting layer — duplicating
Opengrep, jscpd, and much of this stack. Both Qlty and Fallow emit CodeClimate format, so a
unified dashboard remains possible later without adopting Qlty now.

## Build deviations — 2026-08-18

Found during implementation, recorded so the doc stays the source of truth:

- **PHP Insights → PhpMetrics 3 (3.0.0rc8), settled 2026-08-27.** Insights is not
  installable and the aspiration is dropped. Its dependencies pin it to an older PHPUnit
  than Pest 5 requires: v2.14.2 needs `sebastian/diff ^6|^7` against 9.0.0 here, and
  forcing resolution fails on `cmgmyr/phploc` needing `phpunit/php-file-iterator ^3|^6`.
  Its Style, Code and Architecture scores duplicate Pint, Larastan and the Pest arch
  tests; only its headline number was unique. PhpMetrics is kept for complexity, coupling
  and maintainability, which nothing else here measures, and it stays advisory.
  Original note follows: Insights does not resolve against Laravel 13:
  every release caps at `symfony/console ^6`, and its phploc dependency caps at
  `phpunit/php-file-iterator ^6` against the ^7 that Pest 5/PHPUnit 13 bring. This is the
  "Insights lags majors" risk the tooling section named, realized. PhpMetrics is
  framework-agnostic (static file parsing, no framework binding), 2,610★, pushed within a
  week of the audit — but 3.x is a **release candidate**. If Insights ships Laravel 13
  support, swapping back is a two-line composer change and its min-quality thresholds make
  the better *gate*; PhpMetrics is the better *report*.
- **Laravel 13.26 / Pest 5.1.1** — the scaffold landed a major newer than the doc assumed.
  The skeleton's `phpunit/phpunit ^12.5` pin was removed; Pest owns the PHPUnit dependency.
- **PHP 8.4-fpm-alpine** image confirmed; Horizon requires `ext-pcntl` (compiled in the
  image; composer installs use `--ignore-platform-req=ext-pcntl`).

- **Built 2026-08-18, all gates verified green.** Further deviations found while
  building: Opengrep publishes signed release binaries rather than a Docker image, and the
  musllinux build is the one that runs on Alpine — both scanners are baked into the `tools`
  image at build time, so no gate depends on a host install or on GitHub being reachable;
  Betterleaks scans *history*, so the deliberate compose/.env dev
  password needs a `.betterleaks.toml` allowlist (scoped to that exact line shape), and its
  entropy thresholds mean low-entropy test keys pass — verify gates with realistic secrets;
  compose must NOT inject app config as env vars (they override phpunit's test env and point
  `make check` at the dev database) — config lives in `server/.env`; nginx `try_files` rewrites
  re-run location matching and fall into the SPA proxy — Laravel locations use direct
  `fastcgi_pass`; TanStack Table shipped v9 (v8's `useVueTable` API is gone); the
  dependency-analyser correctly flagged `pest-plugin-arch` and `phpunit` as shadow deps —
  now declared. Lefthook hook total: ~0.9s for a 49-file commit.
- **Still open after build:** Pest browser/Playwright E2E tests (harness wired, no tests
  written); Laravel Boost not yet installed.
- **BigOrderSeeder, post-build fix (2026-08-18):** the first real Postgres run exposed a
  chunked-write ordering bug — the lines buffer fills ~10x faster than the orders buffer,
  so line chunks flushed before their parent orders existed (FK violation). Invisible to
  the sqlite-guard unit test. Fixed: parents always flush first, orders carry explicit ids
  (sequence realigned via setval afterward), the whole run is one transaction so a crash
  cannot strand partial state, and widgets upsert on sku. Verified: 50k orders + 499,985
  lines in ~11s, POST still 201 afterward. Honesty note: at 50k orders the offset penalty
  is ~25% (20ms→25ms at page 3000), not the literature's 40x — that needs millions of
  rows. The 500k lines table is where exercise 04's N+1 does its real damage.

## Redis vs Valkey — settled on Valkey, 2026-08-21

**Outcome: Valkey** (`valkey/valkey:9-alpine`, BSD-3-Clause).

The route there is worth recording, because the first argument for it was wrong and the
right one is different.

Tony proposed Valkey on the premise that Redis had gone closed-source. Half true: Redis Ltd
left BSD in March 2024 (RSALv2/SSPLv1), but **Redis 8 re-added AGPLv3 in May 2025**, so
Redis is open source again — under copyleft rather than the old permissive terms. Running
an unmodified Redis server carries essentially no AGPL obligation; you are not distributing
it. On that correction the decision briefly flipped back to Redis 8.

**The argument that actually holds** is not about openness at all:

- **BSD-3 vs AGPL in someone else's audit.** AGPL is a line item in client dependency
  reviews, and some corporate legal teams ban it by policy without reading the analysis.
  Chronicle builds for clients, so a permissive license avoids a meeting rather than a
  lawsuit.
- **Governance.** Linux Foundation multi-vendor stewardship cannot relicense on one
  company's decision — and that is not hypothetical here; it already happened once.
- **Distro defaults.** Fedora 42, Ubuntu 26.04 LTS and Debian 13 ship Valkey.

**Compatibility is a non-issue, verified rather than assumed.** Same RESP protocol and
commands, ships `redis-cli`/`redis-server` symlinks, and reports `redis_version` alongside
`valkey_version` so clients cannot tell. Laravel, phpredis and Horizon needed zero changes:
only the compose image and `REDIS_HOST`. The `REDIS_*` env names stay because they are
Laravel's config keys, not a claim about the server.

**If a project ever needs to go back**, Redis 8 is the same two-line swap in reverse; it
also ran here green.

## Adoption path — clarified 2026-08-19

Lee: if this build architecture is chosen, the real project gets **re-rolled fresh in a new
container**, cherry-picking pieces — this repo is the demo and the catalog, not the seed.
Consequences: effort here optimizes for the training session, not for template polish; this
document is the shopping list for the re-roll (tools with evidence, rejections with
reasons, configs with commented whys). A "red-first" workshop variant — repo clones with
every gate failing, the session is turning it green, finale deletes the training wheels —
was considered and parked as the v2 workshop format, to be built fresh from this doc rather
than converted from this repo.

## Open items

1. Fallow boundary preset for `web/` — `feature-sliced` is the likely fit; confirm against
   the actual directory layout.
2. Which Opengrep rule packs to enable, and whether to run the Semgrep community rules
   under their proprietary rules license or stick to Opengrep-native and third-party packs.
3. Trivy (container CVEs) and Renovate or Dependabot deferred — Trivy is too noisy for a
   local gate and belongs in CI; Renovate needs a GitHub remote that does not exist yet.
4. Whether a consuming project records this stack as its own ADR. Adopting the sandbox-stack
   effectively decides that project's stack, and that decision deserves to be written down
   on the project side.
5. **Resolved 2026-08-21:** this is a Chronicle-wide asset, so it lives at
   `~/Sites/chronicle/sandbox-stack` as its own repo — deliberately NOT inside any client
   workspace. Every client-specific name, reference and cross-link has been stripped:
   compose project, database, package names and this document. Bring it together with a
   client project only at adoption time, never by nesting.
6. Auth for the SPA + API split — Sanctum SPA cookie mode is the default assumption, not
   yet confirmed.
7. Starting thresholds for the two scoring tools. Record scores without failing the build
   for the first weeks, then ratchet the minimum grade up once the baseline is stable. A
   scoring gate that fails on day one is a scoring gate the team deletes.
8. **pnpm — adopted 2026-08-19.** Its non-flat `node_modules` makes phantom JS
   dependencies structurally impossible — the filesystem-level twin of what
   composer-dependency-analyser catches on the PHP side.
9. **Hostname routing through Traefik — landed 2026-08-26.** `compose.proxy.yaml` is an
   overlay carrying the Traefik labels and the shared `reverse-proxy` network. `make up`
   layers it on when that network exists and skips it when it does not, so one command
   serves both audiences and neither has a second thing to remember. It stays a separate
   file because compose aborts an `up` when a network marked external is absent, which
   would make every clone depend on the Chronicle proxy stack. The network is declared
   external precisely so this project can only ever join one the proxy created, never make
   one. The base bundle still publishes 8081 and references no shared network.
   The overlay also publishes `horizon.`, `mailpit.` and `gates.` subdomains, following the
   `<service>.<project>.test` convention the reverse proxy documents. Horizon and the gate
   viewer are paths on the app rather than services, so those hosts route to the same
   container and redirect the root to the right path rather than rewriting the prefix away,
   which would break the URLs Horizon builds from `Horizon::path()`.
10. **FrankenPHP and Octane worker mode — adopted 2026-08-26.** Replaces nginx and php-fpm
   with one process that is both the Caddy web server and the PHP runtime, booting Laravel
   once and keeping it resident. Routing that nginx performed now lives in
   `docker/frankenphp/Caddyfile`. RoadRunner was considered and rejected: its jobs plugin
   is a Horizon replacement rather than a web-server choice, and queues here are processed
   by the separate `horizon` container regardless of what serves HTTP. Rationale, the cost
   case and the state-isolation rules are in `docs/frankenphp.md`.
11. **Exercise 06 — landed 2026-08-26.** State leakage under worker mode: a static holding
   request-derived data serves it to the next caller. It passes Pint, Larastan and any
   single-request test, and no analyzer in `make check` detects it. The test issues two
   sequential requests as different callers inside one test method, because separate
   methods rebuild the application and rebuilding is what worker mode stops doing.
12. Re-audit cadence. This stack contains three tools under two years old (Fallow,
   Betterleaks, Opengrep) and one with a single maintainer (`Phauthentic/phpstan-rules`).
   Re-run the maintenance audit at each major template revision.
