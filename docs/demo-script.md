# sandbox-stack demo script: 20 minutes

Presenter notes. Commands are exact and each one has been run against a live stack; run
them from the repo root. Have three browser tabs open before you start,
http://localhost:8081, http://localhost:8081/horizon, http://localhost:8025: plus a
terminal big enough for the room to read.

## 0. Before the room fills (not part of the 20)

```sh
pnpm run up
```

First build takes minutes: never do it live. Verify all three tabs load. Keep Horizon on
its dashboard page and Mailpit on its empty inbox.

## 1. One command, whole stack: 2 min

```sh
docker compose ps
```

**Say:** eight services, one command, one collapsible group in Docker Desktop. Point at
`horizon` and `app` being separate containers: "the queue worker is a different process on
purpose; you're about to see why."

Run `docker compose ps -a` if anyone asks about the ninth: `init` shows `Exited (0)`. It is
the boot sequence: config, dependencies, migrations, seed data, and it is a container
that runs to completion rather than a script on your laptop, which is why `docker compose
up` on its own reaches the same state this did.

**Audience sees:** 8 services `running`, and `init` exited cleanly.

## 2. Async made visible: 5 min

This is the beat the whole container layout exists for. Arrange the terminal, Horizon tab,
and Mailpit tab so all three are visible at once.

The API takes a `widget_id` (database id), so grab a real one first: ids are not
stable across machines:

```sh
WIDGET_ID=$(docker compose exec -T db psql -U sandbox_stack -d sandbox_stack -tAc 'SELECT min(id) FROM widgets')

time curl -s -X POST http://localhost:8081/api/orders \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d "{\"customer_email\": \"demo@example.com\", \"lines\": [{\"widget_id\": $WIDGET_ID, \"quantity\": 3}]}"
```

Optional aside: validation is the first gate a request meets. Send `sku` instead of
`widget_id`:

```sh
curl -s -X POST http://localhost:8081/api/orders \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d '{"customer_email": "demo@example.com", "lines": [{"sku": "WID-0001", "quantity": 3}]}'
```

A clean 422 names the exact field and its array position (`lines.0.widget_id`): no
stack trace, no 500, and no domain code ran. The FormRequest said no at the door.

Three things happen, in order, and you narrate each:

1. **The response returns in tens of milliseconds.** Point at the `time` output. No email
   was sent in that window: the request only *decided* and *recorded*.
2. **Switch to Horizon.** Recent Jobs shows `SendOrderConfirmation` appearing and completing.
   "The action fired an `OrderPlaced` event; a listener queued this job; a different
   container ran it."
3. **Switch to Mailpit.** The confirmation email is in the inbox.

**Say:** request fast, side effects later, and every stage of "later" is observable. Actions
decide, events announce facts, jobs do the work. If Horizon were hidden inside the app
container you'd be taking async on faith.

Run the curl a second time if the room wants to watch it again: it's the best 10 seconds
of the demo.

## 3. The hook that says no: 3 min

```sh
printf 'aws_access_key_id = AKIAJ4KXQ7M2NPBT6WRD\naws_secret_access_key = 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\n' > oops.txt
git add oops.txt
git commit -m "add config"
```

Do not "simplify" this to AWS's documentation key (`AKIAIOSFODNN7EXAMPLE`): scanners
deliberately ignore low-entropy example keys, the commit would sail through, and the
beat dies on stage. The pair above is fake but statistically shaped like the real thing;
it is verified to block.

**Audience sees:** the commit is **refused**. Betterleaks names the file, the line, and the
rule that matched. Nothing reached history.

**Say:** this ran in under a second, on staged files only, in parallel with Pint, Prettier,
and ESLint: the whole pre-commit budget is five seconds, because a slow hook is a deleted
hook. And yes, `--no-verify` exists and is allowed; the rule is you say so in your PR.

Clean up on screen so nobody copies the key:

```sh
git reset HEAD oops.txt && rm oops.txt
```

## 4. Exercises 01 → 06: 8 min (skim 05 and 06 if the clock is tight)

```sh
pnpm run exercise -- N=01
```

**Talking point:** Larastan flags the nullable deref, `vue-tsc` flags the leaking `any`,
before any code executed. "You just skipped the debugging session where you'd have found
this in production."

```sh
pnpm run exercise -- N=02
```

**Talking point:** the one everything hinges on. `>` where the reorder rule says `>=`. Pint
is happy, Larastan is happy, every linter is green: the code is *wrong* and only a test
knows. Gates catch categories; tests catch *your* bug. This is why we write the test first.

```sh
pnpm run exercise -- N=03
```

**Talking point:** jscpd shows the same stock calculation pasted three ways in PHP and the
same twelve-class Tailwind string in three Vue components. The lesson isn't "duplication
bad": it's that the tests from 02 are what make the refactor *safe*. Extract a component,
not an `@apply` rule.

```sh
pnpm run exercise -- N=04
```

**Talking point:** correct is not fast. The N+1 fires dozens of queries for one page,
that is the vivid half at this seed size. Be honest about the other half: on 50k orders
the `OFFSET` penalty here measures ~25% (roughly 20ms → 25ms by page 3000); the
5ms-to-800ms horror stories are real but need millions of rows. The mechanism is what
matters. Postgres scans and discards every prior row, so the cost *grows with depth*
while cursor pagination stays flat at the price of page numbers. Tradeoff, not a fix.

```sh
pnpm run exercise -- N=05
```

**Talking point:** an injectable `shell_exec` and an `eval()`. Pint formats them, Larastan
types them, the tests pass: every other gate in this repo waves both through. Only the
security scanner objects. Beat 3 already showed the other half of this exercise, so if the
room saw the credential get blocked, this is the thirty-second version.

```sh
pnpm run exercise -- N=06
```

**Talking point:** the one that only exists because of how we serve the app. A static
outlives the request that set it, so request one is correct and request two answers with
request one's caller. Under php-fpm this was genuinely harmless: the process died and took
the static with it. Worker mode keeps it alive. "This is the bug class you inherit the day
you make things fast, and no linter in the table above can see it."

## 5. Finale: 2 min

```sh
pnpm run check
```

**Audience sees:** every gate from the README table runs across the full tree and comes up
green: format, static analysis, dead code, duplication, architecture boundaries, SAST,
secrets, CVEs, and both test suites.

> Presenter note: this beat needs the trials unsolved. If you rehearsed the
> exercises on this clone, run `git checkout -- server/app/Trials web/src/trials`
> before the room arrives, or the shipped-state pins fail and the finale is red.

**Say:** this exact command is the definition of done. Nothing you watched today was a
special demo mode: it's what runs on every commit and every check, starting now.
