# sandbox-stack

A containerized Laravel 13 + Vue 3 starter whose real product is the quality gates: every
commit is linted, scanned, and tested before it lands, and the exercises teach you why.
The widget-orders domain is a deliberately generic sample: delete it when real work begins.

## Start here

```sh
pnpm install     # host tools, and installs the git hook
pnpm run up      # boots the bundle. First run takes a few minutes
pnpm run trials  # a read plus six exercises, and where you are in them
```

`pnpm run trials` prints them, marks the ones you have finished, and gives
you the exact next command and the file to read. Each one puts a tool on the
stand: a real gate, a real failure, and a small fix. Two surfaces, this
terminal and your editor.

| # | One line |
|---|---|
| 00 | TypeScript, on trial: three pairs of the same function, one JS and one TS, where the JS half ships a bug the TS half cannot express. A read, ten minutes |
| 01 | A nullable deref (PHP) and a leaking `any` (TS): the tools find both before anything runs |
| 02 | `>` where the business rule says `>=`: no gate catches it; only a test does. The case for TDD |
| 03 | The same logic pasted three ways in PHP, the same button classes pasted into three components: jscpd flags it, tests make the refactor safe |
| 04 | An N+1 and deep `OFFSET` pagination against 500k rows: correct is not fast; cursor vs offset |
| 05 | An injectable shell call and an `eval()`: every other gate passes them; only the security scanner objects |
| 06 | A static that outlives the request: request one is correct, request two answers with request one's caller. **Only if FrankenPHP worker mode is chosen**, which is still open |

01 through 06 live in `server/app/Trials/<NN>-*`, each with its own README,
and each hands off to the next when you finish it. 00 is a read rather than a
fix, and it comes first because three of the six touch TypeScript and the very
first one touches it immediately.

---

**Everything below is reference.** What the bundle serves and on which ports,
the full tool list and the case for each one, database client settings, and the
house rules. None of it is needed to start.

## What you need on your machine

Four things, and this is the whole list:

| Tool | Why |
|---|---|
| Docker | Runs the bundle |
| Git | Clones this, and runs the pre-commit hook |
| Make | The command runner every target below goes through |
| Node + pnpm | Installs the two host-side tools: lefthook (git executes hooks host-side, so it cannot live in a container) and jscpd |

Everything else runs in a container and is nobody's install problem: PHP,
Composer, Pint, Larastan, Pest, PhpMetrics, Prettier, ESLint, `vue-tsc`,
Fallow, Vitest, Betterleaks and Opengrep. No scanner, formatter, type checker
or interpreter is ever read from your host.

## What the bundle serves

First boot installs dependencies and seeds ~500,000 rows inside the `init`
container. It takes a few minutes and prints nothing while it works;
`docker compose logs -f init` shows the detail. Later boots are quick, because
every step of it is idempotent.

| URL | What |
|---|---|
| http://localhost:8081 | The app (FrankenPHP routes `/api/*` to Laravel, everything else to the Vue SPA) |
| http://localhost:8081/horizon | Horizon: watch queued jobs get picked up |
| http://localhost:8025 | Mailpit: every email the app sends lands here |
| http://localhost:8082 | pgweb: browse the database in a browser, no client to install |
| `localhost:55432` | Postgres, for an external database client. See below |
| http://localhost:8081/gates | Live view of any `pnpm run page -- RUN=<target>` run: e.g. `pnpm run page -- RUN=check` mirrors the whole gate sweep to the browser, colors and verdict included |

`make help` lists everything else. `docker compose up` works too, and reaches
the same configured, migrated, seeded state: the boot sequence lives in
`compose.yaml` rather than in the Makefile, so there is one boot path however
you enter it.

### Optional: a hostname instead of a port

Machines running the Chronicle reverse proxy also reach the same bundle at
`http://sandbox-stack.test`, HMR included. There is nothing extra to run:
`pnpm run up` looks for the shared `reverse-proxy` network and layers the
hostname routing on when it finds one.

| URL | What |
|---|---|
| http://sandbox-stack.test | The app |
| http://horizon.sandbox-stack.test | Horizon |
| http://mailpit.sandbox-stack.test | Mailpit |
| http://gates.sandbox-stack.test | The gate-run viewer |
| http://pgweb.sandbox-stack.test | pgweb |
| `127.0.0.1:6432` | Postgres, via the proxy stack. See below |

That layers `compose.proxy.yaml` onto the base file, joining the shared
`reverse-proxy` network and adding Traefik routing labels. The proxy stack must be
running first, since it is what creates that network and answers DNS for `.test`.
This project only ever joins that network and never creates it, which is why the
overlay declares it `external: true`. One dnsmasq rule answers every name under
`.test` at any depth, so the subdomains need no DNS entry of their own.

Both routes are live at once. The overlay only adds, so the published ports
keep working for anyone who ignores the proxy entirely, on the same running
containers. Hot reload follows whichever address the browser used, rather than
being pinned to one of them.

Horizon and the gate viewer are paths on the Laravel app rather than servers of
their own, so their subdomains route to the same container and redirect the root
to the right path. The prefix is deliberately not rewritten away: Horizon builds
its own asset and API URLs from `Horizon::path()`, and stripping `/horizon` here
would make the dashboard request `/horizon/horizon/api` and 404.

Nothing above depends on the proxy: without it, `pnpm run up` boots the same
bundle on the ports listed earlier and simply adds no hostnames.

Start the proxy *after* the stack and the hostnames stay dark until the next
`pnpm run up`. A container's network membership is fixed when it is created,
not when it starts, so the GUI start button in OrbStack or Docker Desktop
restores whichever of the two arrangements the containers were built with. It
cannot move them between the two; only `up` can.
The database is not routed by Traefik, because Postgres carries no hostname a proxy
can read. It registers with the proxy stack's pgbouncer instead, through one label on
the `db` service.

## Connecting a database client

TablePlus, DBeaver, DataGrip and psql all work. Two routes, both valid at the
same time.

**Without the reverse proxy.** The bundle publishes Postgres directly:

| Field | Value |
|---|---|
| Host | `localhost` |
| Port | `55432` |
| User | `sandbox_stack` |
| Password | `secret` |
| Database | `sandbox_stack` |

The published port is deliberately not 5432. A Postgres already installed on
your machine holds that one, and nothing here asks you to stop it. Set
`DB_PUBLIC_PORT` in a `.env` beside `compose.yaml` to move it, including back
to 5432 on a machine where nothing else wants it.

**With the reverse proxy.** The proxy stack routes by database name, so one
saved connection reaches every Chronicle project that is running:

| Field | Value |
|---|---|
| Host | `127.0.0.1` |
| Port | `6432` |
| User | anything |
| Password | anything |
| Database | `sandbox-stack` |

The username and password are ignored; the proxy holds the real credentials.
To reach a different project, change the Database field to its compose project
name. Nothing on the host has to be stopped, and several projects can be open
in separate tabs at once.

A client must always name a database. There is no connection that lists every
project's databases in one sidebar, because each project runs its own Postgres
cluster with its own catalogue.

For browsing without installing anything, pgweb is at
<http://localhost:8082>, or <http://pgweb.sandbox-stack.test> with the proxy.

## The tools, one screen

Each tool is ON TRIAL: the team decides what stays after the session. The Audition
column is where the demo puts that tool on the stand.

Every tool below runs in `pnpm run check`; the bolded four also run on every commit.

| Tool | What it does for you | A thing it actually catches | Audition |
|---|---|---|---|
| **Laravel Pint** | Formats PHP to the Laravel style: style debates end | A hand-edited seeder with the wrong import order | every commit; `pnpm run fix` |
| **Prettier** (+ Tailwind plugin) | Formats TS/Vue/CSS and sorts Tailwind classes into one canonical order | Two devs' diffs fighting over class order | every commit; on save |
| **ESLint** (+ Vue, Tailwind plugins) | Flags suspicious JS/TS/Vue patterns before they run | An `any` leaking through a component prop; `px-2 px-4` contradicting itself | every commit; **Ex 01** |
| **Betterleaks** | Scans staged changes and history for committed credentials | A real AWS key pair in `oops.txt`: commit refused in 0.1s | **Ex 05b** + demo beat 3 |
| Larastan (level 8) | Reads your PHP without running it; type-checks Eloquent-heavy code | Calling `->unitPriceCents` on a Widget that can be `null` | **Ex 01** |
| `vue-tsc` | The same job for the frontend: type-checks TS across `.vue` SFCs | Passing a formatted string where integer cents are required | **Ex 01**; trial 00, in `web/src/trials/00-typescript/` |
| dead-code-detector | Finds PHP nobody calls, and it knows Laravel, so route-referenced controllers don't false-flag | A method whose only caller was deleted last sprint | `make check` |
| composer-dependency-analyser | Ensures composer.json tells the truth | Using `pest-plugin-arch` without declaring it (found in THIS repo's build) | `make check` |
| Phauthentic circular-module rule | Fails the build on `Orders → Inventory → Orders` module cycles | The dependency knot that makes modules unextractable | `make check` |
| Pest arch tests | Your layering as executable tests: `Http → Application → Domain`, never backwards | A Domain class quietly importing a controller | `make check` (7 arch tests) |
| Pest 5 | The PHP test framework everything above serves | The `>` vs `>=` boundary bug no analyzer can see (exercise 02) | **Ex 02**: its star witness |
| Vitest | Frontend unit/component tests | OrdersTable not refetching when you click Next | `make check` |
| PhpMetrics * | Backend maintainability report: complexity, coupling, per-class scores (advisory) | The class your team fights every sprint, in a chart | `make score`: complexity, coupling, violations |
| FrankenPHP + Octane | Serves the app in worker mode: Laravel boots once and stays resident, instead of rebuilding per request | The static holding one caller's identity that serves it to the next | **Ex 06**; `docs/frankenphp.md` |
| Fallow | Frontend health: dead code, cycles, complexity hotspots, boundary rules, A–F score | An exported helper no component imports anymore | `make score` (health 90 A) + `make check` |
| jscpd | Finds copy-paste across BOTH stacks | The stock calculation pasted three ways (exercise 03) | **Ex 03**: including its LIMITS (drift evades it) |
| Opengrep | Security scanning across both stacks: 1074 community rules | An injectable `shell_exec`, an `eval()`. NOT deep taint: tested, see Ex 05's limits | **Ex 05**, and its honest limits |
| `composer audit` / `pnpm audit` | Checks dependencies against published CVEs | The transitive package that got a CVE last Tuesday | `make check` |
| Pest browser (Playwright) | Drives a real browser through the app: `pnpm run check:e2e` | The bug that only exists where Laravel meets Vue | not yet wired: first team task? |

\* PhpMetrics reports complexity, coupling and maintainability. Nothing else here
measures those, and it is advisory: `make score` never fails a build. PHP Insights was
the original pick and is not installable, because its dependencies pin it to an older
PHPUnit than Pest 5 requires. Its style and architecture scores duplicate Pint, Larastan
and the arch tests in any case.

**About the CVE gates:** `composer audit` reads its advisories from packagist over
the network, so it fails when packagist does rather than when your dependencies are
bad. That happened once while this repo was being built, and a gate that goes red
because someone else had a bad afternoon is a gate people learn to ignore. It runs
with `--ignore-unreachable`: a genuine advisory still fails the build, an outage no
longer does. The tradeoff is real and worth naming out loud, because it means a green
sweep during an outage has not actually checked anything. Pin that down in CI, where
the network is a controlled input, rather than on a laptop.

**About jscpd's report:** it will always list a few small clones. Laravel's Resource and
ServiceProvider skeletons are idioms every such class opens with, and a token scanner
cannot tell idiom from paste. That is fine and deliberate: the report is information; the
verdict is the duplication *percentage* (`threshold: 2` in `.jscpd.json`). The gate barks
when duplication grows, not because sandbox-stack exists. A repo with zero clone findings
usually means someone tuned the scanner into silence.

Two speeds: **pre-commit** (the bolded four, staged files only, parallel, sub-second) and
**`pnpm run check`** (everything, full tree, run it before a PR).

## Daily commands

`make help` lists everything; every target also has a pnpm alias:

```sh
pnpm install                # host-side tools: lefthook (git hook) + jscpd
pnpm run up / down          # bundle lifecycle (adds .test hostnames if the proxy is up)
pnpm run check              # the full sweep
pnpm run page               # the sweep, mirrored to localhost:8081/gates
pnpm run trials             # the six, and which are done
pnpm run exercise -- N=02   # any one of them directly
pnpm run seed:big           # rebuild exercise 04's 500k rows from scratch
```

Booting already seeds those 500k rows, so `seed:big` is for putting the dataset
back the way it started after an exercise has churned it.

## The rules

- **Pre-commit stays under five seconds.** That budget is the reason the hook survives.
  If it ever gets slow, that's a bug: file it, don't delete the hook.
- **`git commit --no-verify` is sanctioned.** Sometimes you need to commit a known-red
  state. The deal: say so in your PR. A hook you can't bypass is a hook that gets deleted;
  a bypass you hide is a lie to your reviewers.
- **Import everything a file uses, explicitly: even same-namespace classes.** Editors
  across the team (PhpStorm, Sublime LSP, VS Code extensions) all resolve and flag by
  imports; `server/pint.json` turns off `no_unused_imports` so Pint never strips them. The
  trade: pruning imports you stop using is on you and your editor's organize-imports.
- **`@apply` is banned.** Reaching for it turns Tailwind back into the CSS you were
  escaping. Repetition means extract a Vue component, not a stylesheet rule.
- **Never `docker compose down -v`.** It destroys the database volume. Use `pnpm run reset`,
  which asks first.

## Layout

```
server/     Laravel API. Domain / Application / Http layering, enforced by a Pest arch test
web/     Vue 3 + TypeScript SPA. Vite, Tailwind v4, TanStack Table + Query
docker/  Images and Caddyfile for the compose bundle (app, init, web, db,
         valkey, horizon, pgweb, mailpit, tools)
bin/     Helper scripts (exercise runner, etc.)
```
