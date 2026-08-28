# Exercise 03: Duplication, and the tests that make removing it safe

**Tools on trial:** jscpd (detection AND its limits: the drifted copy evades it) and Pest as the refactoring safety net.

## The lesson

1. **Copy-paste is a loan.** The available-to-promise math lives three times
   inside ONE class here (`Availability.php`: `forCheckout`, `forReport`,
   `forApi`), because pasting was always five minutes while extracting felt
   risky. The third copy has drifted in shape. The frontend version of the
   same smell: the twelve-class Tailwind button (and its busy spinner)
   pasted into three Vue components in `web/src/trials/03-non-dry/`.
2. **Green tests are what turn rewriting into refactoring.** The suite in
   `tests/` pins all three PHP copies with one table of business cases. It
   is green before you start and must stay green after every edit.

## Run it

```sh
pnpm run exercise -- N=03        # or: bin/exercise.sh 03
```

jscpd reports the clones on both stacks (with a green summary table,
a report is not a verdict), then the Pest net runs.

## Fix it: every edit is marked `@FIXME`, and nothing gets created

**PHP** (`Availability.php`): the shared private method already exists at
the bottom of the class. In each of the three public methods: uncomment
the delegation line, then delete everything from the
`// --- DELETE FROM HERE ...` line through the `// --- TO HERE ---` line
that closes it. Rerun between edits.

**Vue**: `BaseButton.vue` already exists. In each of the three buttons:
add the import, swap the `<button>` element for the one-line `<BaseButton>`
usage printed in its `@FIXME` comment. Rerun.

Done = jscpd finds nothing on either stack and the tests never blinked.

Then run `pnpm run fix`. You just hand-wrote Vue, and Prettier has opinions
about it that `pnpm run check` enforces. Letting the formatter settle them is
the point of having one.

## Fine print worth saying out loud

- The drifted `forApi` copy does NOT appear in jscpd's report: reshaped
  clones evade token windows this small. Only the agreement tests prove it
  always computed the same answer. Detectors have limits; nets don't.
- The exercise runner fails loudly if jscpd analyzed zero files: a
  missing report is a setup failure, not clean code.

---

**Next:** `pnpm run exercise -- N=04`, two calls every other gate waves through.

`pnpm run trials` shows all six and which are green.
