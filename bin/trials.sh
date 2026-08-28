#!/usr/bin/env bash
#
# bin/trials.sh: where you are in the trials, and the exact next command.
#
# Reads .gates/progress, which bin/exercise.sh writes when an exercise's own
# gate turns green. Nothing is recomputed here: the runner owns the verdict, so
# this checklist cannot disagree with it.

set -u
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROGRESS="$ROOT/.gates/progress"

bold=$'\033[1m'; dim=$'\033[2m'; green=$'\033[32m'; off=$'\033[0m'

# number|README path|one line. Trial 00 lives outside the Trials tree
# because it is the frontend's own material, so the path is stored whole
# rather than assembled from a directory name.
EXERCISES="\
00|web/src/trials/00-typescript/README.md|TypeScript, on trial. A read, not a fix
01|server/app/Trials/01StaticAnalysis/README.md|The tool finds the bug before you run anything
02|server/app/Trials/02LogicBug/README.md|No gate catches a wrong '>'. Only a test does
03|server/app/Trials/03NonDry/README.md|Copy-paste on both stacks, refactored under green tests
04|server/app/Trials/04NPlusOne/README.md|Correct is not fast: the N+1, and OFFSET at depth
05|server/app/Trials/05Security/README.md|Every other gate waves these two calls through
06|server/app/Trials/06StateLeak/README.md|Request two answers with request one's caller. Worker mode only"

done_with() { [ -f "$PROGRESS" ] && grep -qx "$1" "$PROGRESS"; }

printf '\n  %ssandbox-stack: the tools on trial%s\n\n' "$bold" "$off"
printf '  One read, then six exercises, in order. Each puts a tool on the\n'
printf '  stand: a real gate, a real failure, and a small fix. Two surfaces,\n'
printf '  this terminal and your editor. The verdict on each tool is yours.\n\n'

next=""
while IFS='|' read -r num readme line; do
    if done_with "$num"; then
        printf '  %s[x] %s%s  %s\n' "$green" "$num" "$off" "$line"
    else
        printf '  [ ] %s  %s\n' "$num" "$line"
        [ -z "$next" ] && next="$num|$readme"
    fi
done <<< "$EXERCISES"

echo
if [ -z "$next" ]; then
    printf '  %sAll six are green.%s The gates that graded them are the same ones\n' "$green" "$off"
    printf '  `pnpm run check` runs on every commit from here on.\n\n'
    printf '  One thing to expect: `pnpm run check` is RED right now, and should be.\n'
    printf '  Two tests pin the trials in their broken shipped state, because a\n'
    printf '  solved exercise committed by accident hands the next person nothing\n'
    printf '  to do. You did the work correctly; the pins are doing their job.\n\n'
    printf '  Put them back with:\n\n'
    printf '    git checkout -- server/app/Trials web/src/trials\n\n'
    exit 0
fi

num="${next%%|*}"; readme="${next##*|}"
printf '  %sNext%s   pnpm run exercise -- N=%s\n' "$bold" "$off" "$num"
printf '  %sRead%s   %s\n\n' "$bold" "$off" "$readme"
printf '  %sProgress is recorded when an exercise turns green. Re-run any of them\n' "$dim"
printf '  at any time, in any order; nothing here is locked.%s\n\n' "$off"
