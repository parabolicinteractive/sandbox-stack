# Exercise 03 — Duplication, and the tests that make removing it safe

## The lesson

Two lessons, one on each stack:

1. **Copy-paste is a loan.** The available-to-promise calculation lives in
   three PHP classes here (`CheckoutAvailability`, `ReportAvailability`,
   `ApiAvailability`) because pasting was always five minutes and
   extracting felt risky. One of the copies has already drifted textually
   (`ApiAvailability` — read its comment). The next business-rule change
   must now land in three places, and the fourth copy is how it goes wrong
   for real. The same smell in its most recognizable frontend form: the
   identical twelve-class Tailwind button string pasted into three Vue
   components in `spa/src/training/03-non-dry/`.
2. **Green tests are what turn rewriting into refactoring.** The suite in
   `tests/` pins the behaviour of all three PHP copies with one table of
   business cases — it is green *before* you start and must be green
   *after every step*. With that net, extracting the duplication is
   mechanical, not brave.

## Run it

```sh
pnpm run exercise -- N=03        # or: bin/exercise.sh 03
```

Runs jscpd (config: `.jscpd-training.json`, threshold 0 — any clone is a
finding) over both training trees, then the Pest safety net.

## What the report looks like

```
Clone found (php):
 - CheckoutAvailability.php [34:9 - 53:24] (19 lines, 121 tokens)
   ReportAvailability.php [20:9 - 39:24]
...
Clone found (html):
 - SubmitOrderButton.vue ...  CancelOrderButton.vue ...
┌ php  │ 3 files │ 4 clones │ ~29% duplicated lines ┐
└ html │ 3 files │ 2 clones │ ~33% duplicated lines ┘
ERROR: jscpd found too many duplicates (23.2%) over threshold (0.0%)
```

…followed by the Pest suite: **14 tests, all green.** Clones + green net =
permission to refactor.

## Fix it, step by step (PHP)

1. Create `StockAvailability.php` in this directory — one class, one
   `availableToPromise()` method. Move the algorithm there verbatim from
   `CheckoutAvailability` (the undrifted copy).
2. Rerun the tests. Still green? Nothing broke — you only *added* code.
3. Point `CheckoutAvailability::availableToPromise()` at it (inject or
   instantiate `new StockAvailability`, delegate, delete the local copy).
   **Rerun the suite.** Green means the swap was behaviour-preserving.
4. Repeat for `ReportAvailability`, rerun; then `ApiAvailability`, rerun.
   The drifted guard-clause tail in `ApiAvailability` disappears in the
   swap — the agreement tests prove it always computed the same thing.
5. The wrappers (`canFulfil`, `reportLine`, `payload`) stay where they
   are: they were never duplication, they are each class's actual job.

Then rerun the exercise: the PHP clone count drops to zero and the same 14
tests are still green. **If the net ever goes red mid-refactor, stop and
revert the last step** — that is the net doing its job.

## Fix it, step by step (Vue)

1. Create `BaseButton.vue` in `spa/src/training/03-non-dry/` that owns the
   twelve-class string once and renders a `<slot />` for the label.
2. Replace each button's markup with `<BaseButton @click="...">Label</BaseButton>`.
3. **Do not reach for `@apply`.** Rebuilding the string as a CSS class
   recreates exactly the stylesheet Tailwind exists to avoid — Tailwind's
   own docs say so. In Tailwind, components are the reuse mechanism.

## What green looks like

```
Found 0 clones.
 ✓ … 14 passed
No clones, tests green — exercise 03 complete.
```

## The takeaway

Duplication is not fixed by cleverness; it is fixed by (1) a detector that
finds it (jscpd runs in `pnpm run check` for both stacks, minus this training
tree), and (2) tests that make the extraction boring. Write the net first
when it does not exist — that is the same TDD muscle as Exercise 02.
