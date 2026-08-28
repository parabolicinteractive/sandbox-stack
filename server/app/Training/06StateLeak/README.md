# Exercise 06: the bug that only exists on the second request

```sh
pnpm run exercise -- N=06
```

## What you are looking at

`WhoAmIController` reads a caller's email off the request header and echoes
it back. `CustomerContext` holds it.

The test makes two requests. The first asks as `alice@example.com` and gets
`alice@example.com`. The second asks as `bob@example.com` and gets
`alice@example.com`.

## Why every gate passes it

Run the whole sweep against this class and nothing fires. Pint has no style
to fix. Larastan has no type to flag. The controller builds a brand new
`CustomerContext` on every request, so a reviewer scanning for reuse finds
none. A test that makes one request passes.

The state is on the class, not the object, and the class lives as long as
the worker.

## Why it is new

Under php-fpm every request got its own process, and that process died at
the end of the request and took the static with it. The same code was
genuinely harmless. Octane boots the framework once and keeps the process
alive, which is where the throughput comes from and where this comes from.

The test reproduces it by making both requests inside one test method.
Separate methods would rebuild the application between them, and rebuilding
is the thing worker mode stops doing.

## The fix

Two edits, both marked `@FIXME` in `CustomerContext.php`.

1. Drop `static` from the property declaration. The value belongs to an
   instance that dies with the request, not to a class that outlives it.
2. Write and read through `$this->`, and assign with `=` rather than `??=`.
   `??=` means the first caller's value wins for the life of the worker.

Rerun the exercise. Both requests answer with their own caller.

## What to take back to real code

This is the smallest version of a defect that scales all the way up. Replace
`email` with a tenant id, an organization id, or an authenticated user, and
the same three lines serve one customer's data to another. It passes review,
it passes the gates, and it passes any test that makes a single request.

The rules that prevent it are in `docs/frankenphp.md`. The short form:

- Bind request-derived services with `scoped()`, not `singleton()`.
- Resolve `Auth::user()` and the `Request` per request rather than capturing
  them in a constructor, a static, or a singleton.
- Add stateful services to the `flush` list in `config/octane.php`.

The test that catches this class of bug always has the same shape: two
sequential requests as different callers, asserting nothing crossed between
them.

---

That was the sixth and last.

`pnpm run check` now runs every gate you just met, across the whole tree, and
it is what runs before anything merges. `pnpm run learn` shows the set again.

The tree these exercises live in is throwaway. `server/app/Training/README.md`
lists what to delete when real work starts.
