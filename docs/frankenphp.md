# FrankenPHP and Octane worker mode

The `app` container runs FrankenPHP, which is the Caddy web server and the PHP
runtime in one process. Laravel Octane drives it in worker mode. There is no
nginx and no php-fpm.

## What changes

Under nginx and php-fpm, every request builds a Laravel application from
nothing: read the files, compile the opcodes, register the service providers,
parse the routes, resolve the container, run the business logic, then destroy
all of it. The next request repeats the whole sequence.

Worker mode boots the framework once and keeps it resident. A request arrives
at an application that is already built, runs the business logic, and leaves
the application in place for the next one.

Everything below follows from that single change.

## What it costs and what it saves

Throughput improves by roughly 2x to 3x on published Laravel and Symfony
benchmarks. The saving comes from work that is no longer repeated, so the
proportion is largest where bootstrap is the largest share of a request. An
endpoint that returns a cached value gains the most. An endpoint that waits
280ms on a third-party API gains almost nothing, because bootstrap was never
the reason it was slow. Any projection that applies one ratio to an entire
fleet is arithmetic, not a measurement.

A worked instance comparison, using published us-east-1 on-demand rates:

| | Nginx and php-fpm | FrankenPHP worker mode |
|---|---|---|
| Example fleet | 4x c6g.xlarge (16 vCPU, 32 GiB) | 2x t4g.medium (4 vCPU, 8 GiB) |
| Rate per instance | $0.136/hr | $0.0336/hr |
| Monthly | $397.12 | $49.06 |
| Annual | $4,765.44 | $588.72 |

The arithmetic is correct. The conclusion is not, on its own, because the
saving is produced by the assumed consolidation from 16 vCPU to 4 vCPU rather
than by anything measured. Three things have to hold before that table
describes reality:

1. **CPU has to be the binding constraint.** If the fleet is sized for
   memory, connection count, or burst headroom, removing CPU work frees
   nothing.
2. **Burstable instances have to survive the load.** t4g is burstable. Under
   sustained traffic it exhausts CPU credits and either throttles or bills
   unlimited-mode surcharges, so comparing it to a compute-optimized instance
   at list price flatters the result.
3. **Memory has to fit.** Worker mode holds a booted framework per worker, so
   memory per instance goes up, not down. Cutting 32 GiB to 8 GiB in the same
   move that makes the workload more memory-resident is the line most likely
   to fail in practice.

The defensible version of the claim: worker mode removes per-request
bootstrap, which is real and measurable, and a CPU-bound fleet can usually be
consolidated afterwards. Size the new fleet from a load test against the
actual application, not from a ratio.

## What it demands of the code

The framework surviving between requests is the feature and the hazard. Under
php-fpm, process death cleaned up sloppy state for free. That cleanup is gone.

Octane flushes the framework's own state between requests: the request
instance, session, auth, cookies, config, and temporary container instances.
Application code is where leaks live:

- Bind request-derived services with `scoped()`, never `singleton()`.
- Never capture `Auth::user()` or the `Request` in a constructor, a static
  property, or a singleton. Resolve them per request.
- Add stateful services to the `flush` list in `config/octane.php`.
- Do not read `$_GET`, `$_POST` or `$_SERVER`. They are not reliably
  populated. Use the `Request` object.
- Close connections opened outside the framework's pools in a
  `RequestTerminated` listener.

A static property holding a tenant or organization identifier is the dangerous
case. It serves one caller's data to the next, it passes every single-request
test, and no analyzer in `pnpm run check` detects it. The test that finds it
issues two sequential requests as different callers and asserts nothing bled.

`--max-requests` (default 500) recycles workers, which bounds memory growth.
It does not bound correctness bugs.

## Operational notes

- **Database connections persist per worker.** This removes repeated TCP
  handshakes and reduces load on the database. It also means concurrent
  workers hold concurrent connections, so worker count and the database
  connection ceiling are now the same capacity question.
- **TLS is automatic**, inherited from Caddy. This matters for a container
  terminating its own TLS and matters not at all where a load balancer or
  ingress terminates it first.
- **Server-sent events are native** through Caddy's Mercure support.
  WebSocket broadcasting still runs its own process; FrankenPHP does not
  replace Laravel Reverb.
- **One container replaces two.** No web server sidecar beside a runtime.

## How it is wired here

`docker/frankenphp/Caddyfile` is derived from Octane's own stub, so the
`{$PLACEHOLDER}` names are the ones `octane:start` fills in. The additions are
three handle blocks: the gate viewer, the paths Laravel owns, and a catch-all
forwarding the rest to Vite. That split is the routing nginx used to perform.

The command in `compose.yaml` carries two flags worth knowing:

- `--watch` reloads workers when PHP changes. Without it, an edited file has
  no effect until the container restarts, because the booted application is
  already in memory. It is not optional in development.
- `--admin-port=2019` is explicit because Octane derives the admin port as
  `2019 + (port - 8000)`, which is negative for port 80 and aborts the boot.

Caddy logs one warning at startup about the Caddyfile not being formatted. The
file is canonical; the warning describes the text after Octane substitutes its
placeholders, and Octane's unmodified stub produces it too.
