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

# number|directory|one line
EXERCISES="\
01|01StaticAnalysis|The tool finds the bug before you run anything
02|02LogicBug|No gate catches a wrong '>'. Only a test does
03|03NonDry|Copy-paste on both stacks, refactored under green tests
04|04NPlusOne|Correct is not fast: the N+1, and OFFSET at depth
05|05Security|Every other gate waves these two calls through
06|06StateLeak|Request two answers with request one's caller"

done_with() { [ -f "$PROGRESS" ] && grep -qx "$1" "$PROGRESS"; }

printf '\n  %ssandbox-stack: the tools on trial%s\n\n' "$bold" "$off"
printf '  Six exercises, in order. Each one puts a tool on the stand: a real\n'
printf '  gate, a real failure, and a small fix. Two surfaces, this terminal\n'
printf '  and your editor. The verdict on each tool is yours.\n\n'

next=""
while IFS='|' read -r num dir line; do
    if done_with "$num"; then
        printf '  %s[x] %s%s  %s\n' "$green" "$num" "$off" "$line"
    else
        printf '  [ ] %s  %s\n' "$num" "$line"
        [ -z "$next" ] && next="$num|$dir"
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

num="${next%%|*}"; dir="${next##*|}"
printf '  %sNext%s   pnpm run exercise -- N=%s\n' "$bold" "$off" "$num"
printf '  %sRead%s   server/app/Trials/%s/README.md\n\n' "$bold" "$off" "$dir"
printf '  %sProgress is recorded when an exercise turns green. Re-run any of them\n' "$dim"
printf '  at any time, in any order; nothing here is locked.%s\n\n' "$off"
