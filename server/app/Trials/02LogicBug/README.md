# Exercise 02: The bug no tool can see

**Tools on trial:** Pest, and the deliberate absence of every other tool: Pint and Larastan pass this bug. This exercise is the case for keeping the test framework, and it is the strongest one in the set.

## The lesson

Run every gate this repo owns against `ReorderPolicy.php`: Pint passes it,
Larastan level 5 passes it, PHP Insights would score it well. The types are
perfect. The style is clean. **The code is wrong**: the spec says "reorder
as soon as stock has fallen TO the threshold" and the implementation only
reorders *below* it, so every widget sitting exactly at its threshold
silently never reorders.

Static tools check that code is *coherent*. Only a test checks that code
matches *intent*, and the test that catches this is precisely the one a
test-first developer writes before the policy exists, because the spec
sentence dictates it. Exercise 01 showed what the tools buy you; this one
shows where they stop. That gap is the case for TDD.

## Run it

```sh
pnpm run exercise -- N=02        # or: bin/exercise.sh 02
```

Runs the Pest suite in `tests/` (inside docker).

## What the failure looks like

```
FAIL  App\Trials\LogicBug02\Tests\ReorderPolicyTest
 ✓ it reorders when stock is below the threshold
 ✓ it does not reorder when stock is above the threshold
 ⨯ it reorders when stock is exactly at the threshold

FAILED ... Failed asserting that false is true.
  at app/Trials/02LogicBug/tests/ReorderPolicyTest.php:62
Tests:  1 failed, 2 passed
```

Note which two pass: the comfortable cases. A suite that only tests the
comfortable cases certifies broken code: boundaries are where logic bugs
live, so boundaries are what you test.

## Fix it, step by step

1. Read the spec comment above `needsReorder()`: stock 12, threshold 12
   **must** reorder.
2. Change one character in `ReorderPolicy.php`:

   ```php
   return $threshold >= $stock;   // was: $threshold > $stock
   ```

3. Rerun. Nothing else changes.

## What green looks like

```
 ✓ it reorders when stock is below the threshold
 ✓ it does not reorder when stock is above the threshold
 ✓ it reorders when stock is exactly at the threshold
Tests:  3 passed
== GREEN: the boundary case passes. Exercise 02 complete. ==
```

## The takeaway to carry into real work

The fix took one character; *finding* it without this test would have taken
a warehouse incident. Writing the boundary test first costs about ninety
seconds: that trade is the entire argument for test-driven development,
and it is why the real suites in `server/tests/` state business rules as
tests before the code that satisfies them exists.

---

**Next:** `pnpm run exercise -- N=03`, the same logic pasted three ways, on both stacks.

`pnpm run trials` shows all six and which are green.
