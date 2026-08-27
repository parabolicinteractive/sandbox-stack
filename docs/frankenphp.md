# FrankenPHP and Octane worker mode

The `app` container runs FrankenPHP, which is the Caddy web server and the PHP
runtime in one process. Laravel Octane drives it in worker mode. The same
container is the bundle's front door.

## The request lifecycle

Octane boots the framework once, when the container starts, and keeps it
resident. Service providers register once. Routes parse once. The container
builds once. A request arrives at an application that already exists, runs its
business logic, and leaves the application in place for the request after it.

Everything below follows from that.

## Throughput

Published Laravel and Symfony benchmarks report 2x to 3x more requests per
second in worker mode.

The gain is proportional to how much of a given request was bootstrap. An
endpoint that returns a cached value gains the most. An endpoint that spends
280ms waiting on a third-party API gains close to nothing, because bootstrap
was a small share of its time.

Fleet sizing comes from a load test against the application.

## Infrastructure cost

Lower CPU per request means fewer or smaller instances wherever CPU is the
resource that sizes the fleet. A worked example at published us-east-1
on-demand rates:

| | 4x c6g.xlarge | 2x t4g.medium |
|---|---|---|
| Capacity | 16 vCPU, 32 GiB | 4 vCPU, 8 GiB |
| Rate per instance | $0.136/hr | $0.0336/hr |
| Monthly | $397.12 | $49.06 |
| Annual | $4,765.44 | $588.72 |

Three conditions govern whether a consolidation on that scale holds:

1. **CPU is the binding constraint.** A fleet sized by memory, database
   connection count, or burst headroom releases nothing when CPU work is
   removed.
2. **The target instance class sustains the load.** Burstable classes such as
   t4g accrue and spend CPU credits. Sustained traffic exhausts the balance,
   after which the instance throttles or bills unlimited-mode surcharges.
3. **Memory fits.** Worker mode holds a booted framework per worker, so memory
   per instance is higher than it is under php-fpm.

## State isolation

The application object outlives the request, so state written onto it outlives
the request too. That is where the throughput comes from and where the bugs
come from.

Octane flushes the framework's own state between requests: the request
instance, session, auth, cookies, config, and temporary container instances.
Application code is where leaks live:

- Bind request-derived services with `scoped()`, not `singleton()`.
- Resolve `Auth::user()` and the `Request` per request. A constructor, a
  static property, or a singleton holding either serves one caller's values to
  the next.
- Add stateful services to the `flush` list in `config/octane.php`.
- Use the `Request` object rather than `$_GET`, `$_POST` or `$_SERVER`, which
  are not reliably populated.
- Close connections opened outside the framework's pools in a
  `RequestTerminated` listener.

A static property holding a tenant or organization identifier is the dangerous
case. It serves one caller's data to the next, it passes every single-request
test, and no analyzer in `pnpm run check` detects it. The test that catches it
issues two sequential requests as different callers and asserts that nothing
crossed between them.

`--max-requests` (default 500) recycles workers, which bounds memory growth. It
does not bound correctness bugs.

## Operational notes

- **Database connections persist per worker.** Repeated TCP handshakes
  disappear and load on the database drops. Concurrent workers hold concurrent
  connections, so worker count and the database connection ceiling are one
  capacity question.
- **TLS is automatic**, inherited from Caddy. It applies where the container
  terminates its own TLS, and not where a load balancer or ingress terminates
  it first.
- **Server-sent events are native** through Caddy's Mercure support. WebSocket
  broadcasting runs its own process, Laravel Reverb included.
- **One container serves the application.** No web server beside a runtime.

## How it is wired here

`docker/frankenphp/Caddyfile` is derived from Octane's stub, so the
`{$PLACEHOLDER}` names are the ones `octane:start` substitutes. Three handle
blocks carry the routing: the gate viewer, the paths Laravel owns, and a
catch-all forwarding the rest to the Vite dev server.

The command in `compose.yaml` carries two flags worth knowing:

- `--watch` reloads workers when PHP changes. Without it an edited file has no
  effect until the container restarts, because the booted application is
  already in memory. It is required in development.
- `--admin-port=2019` is explicit because Octane derives the admin port as
  `2019 + (port - 8000)`, which is negative for port 80 and aborts the boot.

Caddy logs one warning at startup about the Caddyfile not being formatted. It
describes the text after Octane substitutes its placeholders. The file itself
is canonical, and `frankenphp fmt` makes no change to it.
