# lb-starter demo script — 20 minutes

Presenter notes. Commands are exact; run them from the repo root. Have four browser tabs
open before you start: http://localhost:8080, http://localhost:8080/horizon,
http://localhost:8025, and a terminal big enough for the room to read.

## 0. Before the room fills (not part of the 20)

```sh
make up
```

First build takes minutes — never do it live. Verify all four tabs load. Keep Horizon on
its dashboard page and Mailpit on its empty inbox.

## 1. One command, whole stack — 2 min

```sh
docker compose ps
```

**Say:** seven services, one command, one collapsible group in Docker Desktop. Point at
`horizon` and `app` being separate containers — "the queue worker is a different process on
purpose; you're about to see why."

**Audience sees:** 7 services, all `running`.

## 2. Async made visible — 5 min

This is the beat the whole container layout exists for. Arrange the terminal, Horizon tab,
and Mailpit tab so all three are visible at once.

```sh
time curl -s -X POST http://localhost:8080/api/orders \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d '{"customer_email": "demo@example.com", "lines": [{"sku": "WIDGET-01", "quantity": 3}]}'
```

Three things happen, in order, and you narrate each:

1. **The response returns in tens of milliseconds.** Point at the `time` output. No email
   was sent in that window — the request only *decided* and *recorded*.
2. **Switch to Horizon.** Recent Jobs shows `SendOrderConfirmation` appearing and completing.
   "The action fired an `OrderPlaced` event; a listener queued this job; a different
   container ran it."
3. **Switch to Mailpit.** The confirmation email is in the inbox.

**Say:** request fast, side effects later, and every stage of "later" is observable. Actions
decide, events announce facts, jobs do the work. If Horizon were hidden inside the app
container you'd be taking async on faith.

Run the curl a second time if the room wants to watch it again — it's the best 10 seconds
of the demo.

## 3. The hook that says no — 3 min

```sh
echo 'AWS_SECRET_ACCESS_KEY=AKIAIOSFODNN7EXAMPLE' > oops.txt
git add oops.txt
git commit -m "add config"
```

**Audience sees:** the commit is **refused**. Betterleaks names the file, the line, and the
rule that matched. Nothing reached history.

**Say:** this ran in under a second, on staged files only, in parallel with Pint, Prettier,
and ESLint — the whole pre-commit budget is five seconds, because a slow hook is a deleted
hook. And yes, `--no-verify` exists and is allowed; the rule is you say so in your PR.

Clean up on screen so nobody copies the key:

```sh
git reset HEAD oops.txt && rm oops.txt
```

## 4. Exercises 01 → 04 — 8 min (about 2 each)

```sh
make exercise N=01
```

**Talking point:** Larastan flags the nullable deref, `vue-tsc` flags the leaking `any` —
before any code executed. "You just skipped the debugging session where you'd have found
this in production."

```sh
make exercise N=02
```

**Talking point:** the one everything hinges on. `>` where the reorder rule says `>=`. Pint
is happy, Larastan is happy, every linter is green — the code is *wrong* and only a test
knows. Gates catch categories; tests catch *your* bug. This is why we write the test first.

```sh
make exercise N=03
```

**Talking point:** jscpd shows the same stock calculation pasted three ways in PHP and the
same twelve-class Tailwind string in three Vue components. The lesson isn't "duplication
bad" — it's that the tests from 02 are what make the refactor *safe*. Extract a component,
not an `@apply` rule.

```sh
make exercise N=04
```

**Talking point:** correct is not fast. The N+1 fires dozens of queries for one page;
`OFFSET` at depth makes Postgres scan and discard every prior row — 5ms on page 1, near a
second by page 500 on the 500k-row seed. Cursor pagination stays flat, but gives up page
numbers. Tradeoff, not a fix.

## 5. Finale — 2 min

```sh
make check
```

**Audience sees:** every gate from the README table runs across the full tree and comes up
green — format, static analysis, dead code, duplication, architecture boundaries, SAST,
secrets, CVEs, and both test suites.

**Say:** this exact command is the definition of done. Nothing you watched today was a
special demo mode — it's what runs on every commit and every check, starting now.
