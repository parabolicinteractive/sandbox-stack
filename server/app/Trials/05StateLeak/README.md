# Exercise 06: the bug that only exists on the second request

```sh
pnpm run exercise -- N=05
```

> **This exercise only applies if the team chooses FrankenPHP in Octane worker
> mode.** That is an open decision, on the same trial as every other tool here.
> Pick nginx with php-fpm instead and the defect below cannot occur: the code is
> genuinely harmless there, and this page becomes a curiosity rather than a rule.
>
> The difference is what happens between two requests.
>
> Under **nginx and php-fpm**, each request gets a fresh process. It boots
> Laravel from nothing, answers, and exits. Anything left behind on a class dies
> with the process, so a value from request one cannot reach request two.
>
> Under **FrankenPHP in worker mode**, Laravel boots once and stays in memory.
> Each request is handed to an application that is already running. Skipping the
> framework bootstrap every time is where the speed comes from, and it is the
> whole reason to run worker mode. The cost is that anything left on a class now
> outlives the request that put it there.
>
> Octane does most of the cleaning for you. Between requests it resets the
> request instance itself, authentication state, session state, queued cookies,
> the locale, and other framework state, so the ordinary Laravel things you
> would worry about are already handled. What it cannot reset is state it does
> not know about: a `static` on a class you wrote, or a singleton that captured
> request data when it was constructed. The `flush` list in
> `config/octane.php` is where you tell Octane about yours, and it is empty
> until someone fills it in.
>
> So the exposure is narrower than "everything leaks now". It is one specific
> gap, in code you own, and the exercise below is the smallest example of it.
>
> Faster, with one new class of bug in exchange. That trade is the thing to vote
> on, and this exercise is here so the vote is an informed one.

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

## Why the test is shaped the way it is

Both requests happen inside a single test method. Separate methods would
rebuild the application between them, and rebuilding is precisely what worker
mode stops doing, so the leak would disappear and the test would pass while the
production bug stayed exactly where it was.

A test that makes one request cannot see this. Neither can a test suite that
gets a fresh application per case, which is most of them.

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

The rules that prevent it are in `docs/frankenphp.md`, and they are worth
reading only if worker mode is the choice. Under php-fpm none of them apply.
The short form:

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
it is what runs before anything merges. `pnpm run trials` shows the set again.

The tree these exercises live in is throwaway. `server/app/Trials/README.md`
lists what to delete when real work starts.
