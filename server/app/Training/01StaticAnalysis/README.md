# Exercise 01 — Static analysis: the tool finds it before you run anything

**Tools on trial:** Larastan (PHP static analysis) and vue-tsc (TS strict mode) — plus, by contrast, everything that CANNOT catch these bugs.

## The lesson

Both halves of this exercise contain bugs that **compile fine, read fine in
review, and crash (or corrupt) at runtime** — a null dereference and two
wrong-type arguments. Nobody has to execute a single line for the tools to
find them: Larastan reads the PHP, `vue-tsc` reads the TypeScript, and both
point at the exact lines. This is the cheapest bug-finding you will ever do,
and it is why `pnpm run check` runs before anything merges.

The TypeScript half carries a second lesson: an **explicit `any` produces no
error at all** — it silently switches the compiler off for everything it
touches. The tool only protects the code you let it see.

## The TypeScript half, if you want its argument first

This exercise asks for two edits in a `.ts` file, and both are the same kind of
edit: naming what a value is. If you would rather see the tool argue for itself
before being asked to use it, `web/src/examples/` puts it on trial the way the
rest of this stack does — three pairs of the same function written once each
way, where the JavaScript version ships a real bug the TypeScript version
cannot express. Ten minutes, and it makes the case with evidence rather than
assertion.

Not a prerequisite. The two edits below stand on their own.

## Run it

```sh
pnpm run exercise -- N=01        # or: bin/exercise.sh 01
```

That runs two commands, and **both must fail** before you fix anything:

- `phpstan analyse -c phpstan.training.neon` (in docker) over this directory
- `npx vue-tsc -p src/training/01-static-analysis --noEmit` (in `web/`)

## What the failure looks like

Larastan, two errors in `StockReport.php`:

```
54  Cannot access property $unitPriceCents on ...Widget|null.   (property.nonObject)
72  Parameter #1 $cents of ...formatCents() expects int, string given.   (argument.type)
```

vue-tsc, two errors in `priceReport.ts`:

```
27  TS7006: Parameter 'rows' implicitly has an 'any' type.
42  TS2345: Argument of type 'string' is not assignable to parameter of type 'number'.
```

Four findings, zero code executed.

## Fix it, step by step

1. **`StockReport.php` line ~54 (null deref).** `find()` honestly returns
   `?Widget`; `lineTotal()` ignores the `null` half. Guard it:

   ```php
   $widget = $this->find($sku);

   if ($widget === null) {
       return "unknown sku: {$sku}";
   }

   return $this->formatCents($widget->unitPriceCents * $quantity);
   ```

2. **`StockReport.php` line ~72 (wrong type).** `reportLine()` formats the
   cents into a string *before* handing it to `formatCents(int $cents)`.
   Pass the raw integer and let `formatCents()` do its one job:

   ```php
   return $widget->name.' — '.$this->formatCents($widget->unitPriceCents);
   ```

3. **`priceReport.ts` line ~27 (implicit any).** Give `rows` its type —
   the interface is already sitting at the top of the file:

   ```ts
   export function totalCents(rows: PriceRow[]) {
   ```

4. **`priceReport.ts` line ~42 (wrong type).** `formatCents` wants integer
   cents: `formatCents(1999)`, not `formatCents('19.99')`. (Untyped
   JavaScript would have *coerced* and rendered `$0.20` — read the comment
   at that line.)

5. **Optional, the `any` leak.** The last two lines produce no error and
   never will — that is the point. To actually close the hole, type the
   boundary where `any` enters: validate `payload` (e.g. with a type guard
   or zod) instead of assigning it straight into `PriceRow[]`.

## What green looks like

```
[OK] No errors        ← Larastan
(vue-tsc: no output, exit 0)
== Exercise 01: what you just saw ==
GREEN. Both analysers are satisfied — exercise 01 complete.
```

## A note on "level 5"

`phpstan.training.neon` is level 5 like the main gate, **plus two knobs**
(`checkNullables`, `checkUnionTypes`) that PHPStan normally bundles at
levels 7–8 — they are what make the null dereference visible. Levels are
bundles of individual checks, not a ceiling: teams ratchet them up as the
codebase gets cleaner. Null being the most common production crash, this
exercise previews that particular check early.

---

**Next:** `pnpm run exercise -- N=02`, a bug no gate in this repo can see.

`pnpm run learn` shows all six and which are green.
