# Training exercises

Six numbered exercises, one lesson each, in the order the team should run
them. Every exercise directory has its own `README.md` with the lesson, the
command, the exact failure you should see, and the fix.

| # | Directory | Lesson |
|---|---|---|
| 01 | `01StaticAnalysis/` (+ `web/src/training/01-static-analysis/`) | The tool finds the bug before you run anything |
| 02 | `02LogicBug/` | No tool catches a wrong `>` — only a test does. The case for TDD |
| 03 | `03NonDry/` (+ `web/src/training/03-non-dry/`) | Copy-paste debt on both stacks; refactor safely under green tests |
| 04 | `04NPlusOne/` | Correct is not fast: the N+1 query explosion, and offset vs cursor |
| 05 | `05Security/` (+ `web/src/training/05-security/`) | An injectable shell call and an `eval()`: every other gate passes them |
| 06 | `06StateLeak/` | State that outlives the request under Octane worker mode |

Run an exercise's own gate with:

```sh
pnpm run exercise -- N=01        # or: bin/exercise.sh 01
```

The stack has to be up. Every exercise is graded by the containers that serve
and check the app — the same PHP, the same TypeScript, the same scanner — so a
green verdict here means the same thing a green `make check` does.

## House rules for this tree

- **The main gates skip it on purpose.** `phpstan.neon`, `.jscpd.json`, and
  friends exclude `app/Training` and `web/src/training` — the planted
  defects must never block a real commit. Each exercise runs its own
  targeted command via `bin/exercise.sh` instead (`phpstan.training.neon`
  and `.jscpd-training.json` at the respective roots exist solely for that).
- **It is throwaway.** Delete `app/Training/`, `web/src/training/`,
  `routes/training.php`, `phpstan.training.neon`, `.jscpd-training.json`,
  and `bin/exercise.sh` wholesale before real work begins. Nothing outside
  those paths references them — `routes/api.php` includes the training
  routes conditionally and goes quiet when the file is gone.
- **Numbered directories are not valid PHP namespaces** (a segment cannot
  start with a digit), so classes in here are not PSR-4 autoloadable and are
  loaded with explicit `require_once`, and test files are PHPUnit
  class-style rather than Pest `it()` functions (Pest derives a namespace
  from the file path). Both quirks are confined to this tree; real code
  never does either.
