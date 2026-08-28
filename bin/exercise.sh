#!/usr/bin/env bash
#
# bin/exercise.sh — run ONE training exercise's own quality gate.
#
# The main gates (`pnpm run check`) exclude app/Training and web/src/training on
# purpose: the exercises contain planted defects that would otherwise block
# every commit. Each exercise instead gets a targeted command, and this
# script is the one place those commands live. Usage:
#
#   pnpm run exercise -- N=01        # or directly: bin/exercise.sh 01
#
# Every path below is absolute (derived from this script's location), so it
# works from any working directory. Every tool runs inside the running stack,
# never on the host: an exercise has to be graded by the same PHP, the same
# TypeScript and the same scanner that serve and check the app, or a green
# verdict here means nothing about a green verdict in `make check`.
#
# The stack must therefore be up. `make up` first.

set -u

# Resolve the repo root from wherever this script lives, so `cd anywhere &&
# bin/exercise.sh 02` still works. BASH_SOURCE survives `bash bin/exercise.sh`
# and `./bin/exercise.sh` alike.
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SERVER="$ROOT/server"
WEB="$ROOT/web"

COMPOSE=(docker compose -f "$ROOT/compose.yaml")

# One definition of "run PHP for this repo": the app container, which is the
# PHP that actually serves the app, with vendor already installed.
php_in_docker() {
  "${COMPOSE[@]}" exec -T app php "$@"
}

# The SPA's toolchain, in the container that owns its node_modules.
web_exec() {
  "${COMPOSE[@]}" exec -T web "$@"
}

if ! "${COMPOSE[@]}" ps --status running --services 2>/dev/null | grep -q '^app$'; then
  echo "The stack is not running. Start it first:" >&2
  echo >&2
  echo "    make up" >&2
  exit 69
fi

# `make learn` reads this to show where you are. Written here rather than
# recomputed there, so the checklist and the verdict can never disagree: an
# exercise is done when its own gate says so, and nothing else gets a vote.
PROGRESS="$ROOT/.gates/progress"
EXERCISE=""

record_verdict() {
  status=$?
  [ -n "$EXERCISE" ] || exit "$status"
  mkdir -p "$ROOT/.gates"
  touch "$PROGRESS"
  remaining=$(grep -v "^$EXERCISE$" "$PROGRESS" 2>/dev/null || true)
  {
    printf '%s\n' "$remaining"
    [ "$status" -eq 0 ] && printf '%s\n' "$EXERCISE"
  } | grep -E '^[0-9]+$' | sort -u > "$PROGRESS.tmp" || true
  mv "$PROGRESS.tmp" "$PROGRESS"
  exit "$status"
}
trap record_verdict EXIT

banner() {
  printf '\n\033[1m== %s ==\033[0m\n' "$1"
}

usage() {
  cat <<'EOF'
Usage: pnpm run exercise -- N=<number>    (or: bin/exercise.sh <number>)

  01  static analysis   Larastan + vue-tsc catch bugs without running code.
                        RED until you fix StockReport.php and priceReport.ts.
  02  logic bug         Types perfect, style clean, code wrong. Only the
                        boundary test sees it. RED until >= replaces >.
  03  non-DRY           jscpd lists the planted clones (PHP and Vue); the
                        tests are GREEN and must STAY green while you
                        extract the duplication. Done when jscpd is quiet.
  04  N+1 queries       The endpoint is correct and slow. RED until one
                        ->with('lines.widget') makes the query count flat.
  05  security          Opengrep finds an injectable shell call and an eval();
                        Betterleaks refuses a planted credential. RED until
                        both dangerous calls are gone.
  06  state leak        Passes on the first request, fails on the second.
                        Worker mode keeps the process alive, so a static
                        outlives the request that set it. RED until the
                        state moves off the class and onto the instance.

Each exercise directory has a README.md with the full walkthrough:
  server/app/Training/<NN...>/README.md
EOF
  exit 64
}

# Set before the dispatch below so the EXIT trap knows which exercise ran.
# A separate `case` rather than a fallthrough arm: `;;&` is bash 4, and macOS
# still ships bash 3.2.
case "${1:-}" in
  0[1-6]) EXERCISE="$1" ;;
esac

case "${1:-}" in

  01)
    # Outcome-aware on purpose: each half is classified from its actual
    # output, not from a prewritten story. Three verdicts per half:
    #   GREEN            — you fixed it
    #   RED, as designed — the planted errors, counted
    #   RED, WRONG REASON— failing without the designed markers: a config
    #                      or environment problem, not the lesson. This has
    #                      happened (a tsconfig exclude once ate the whole
    #                      exercise) and a plain exit code cannot tell.

    banner "Exercise 01a: Larastan on app/Training/01StaticAnalysis"
    php_out=$(php_in_docker vendor/bin/phpstan analyse -c phpstan.training.neon --no-progress 2>&1); php_rc=$?
    printf '%s\n' "$php_out"
    php_designed=$(printf '%s' "$php_out" | grep -c 'property\.nonObject\|argument\.type')
    if [ "$php_rc" -eq 0 ]; then
      php_verdict="GREEN — both PHP bugs fixed."
    elif [ "$php_designed" -gt 0 ]; then
      php_verdict="RED, as designed ($php_designed of 2 planted errors remain in server/app/Training/01StaticAnalysis/StockReport.php)."
    else
      php_verdict="RED for the WRONG reason — no planted markers in the output. Read above; this is a setup problem, not the exercise."
    fi

    banner "Exercise 01b: vue-tsc on web/src/training/01-static-analysis"
    ts_out=$(web_exec pnpm exec vue-tsc -p src/training/01-static-analysis --noEmit 2>&1); ts_rc=$?
    printf '%s\n' "$ts_out"
    ts_designed=$(printf '%s' "$ts_out" | grep -c 'TS7006\|TS2345')
    if [ "$ts_rc" -eq 0 ]; then
      ts_verdict="GREEN — both TS bugs fixed."
    elif [ "$ts_designed" -gt 0 ]; then
      ts_verdict="RED, as designed ($ts_designed of 2 planted errors remain in web/src/training/01-static-analysis/priceReport.ts)."
    else
      ts_verdict="RED for the WRONG reason — no planted markers in the output. Read above; this is a setup problem, not the exercise."
    fi

    banner "Exercise 01: verdict"
    echo "  PHP (Larastan): $php_verdict"
    echo "  TS  (vue-tsc):  $ts_verdict"
    if [ "$php_rc" -eq 0 ] && [ "$ts_rc" -eq 0 ]; then
      echo
      echo "Exercise 01 complete. Nothing was executed at any point — the tools"
      echo "read the code. That is the whole lesson."
      exit 0
    fi
    echo
    echo "Fix the flagged lines (each carries a FIX comment; README.md steps 1-4),"
    echo "rerun, and this verdict flips to green half by half."
    exit 1
    ;;

  02)
    banner "Exercise 02: Pest on app/Training/02LogicBug (expect the boundary test RED)"
    if php_in_docker vendor/bin/pest app/Training/02LogicBug/tests; then
      banner "GREEN — the boundary case passes. Exercise 02 complete."
    else
      banner "RED, as shipped"
      echo "Pint and Larastan both pass this class; only the stock == threshold"
      echo "test caught it. That is the lesson. Fix: README.md, one character."
      exit 1
    fi
    ;;

  03)
    # Outcome-aware like exercise 01: the VERDICT comes from the file
    # state (markers gone, delegations live, tests green), never from
    # jscpd — a clone scanner flags the near-identical @FIXME comments
    # and chains one-liners, so it cannot judge "done". It is the SHOW:
    # it prints the clone report while the pasted state still exists.
    green() { sed $'s/\x1b\[31m/\x1b\[32m/g'; }

    php_file="$SERVER/app/Training/03NonDry/Availability.php"
    php_left=$(grep -c -- '// --- DELETE FROM HERE' "$php_file" || true)
    vue_left=0
    for b in SubmitOrderButton CancelOrderButton ReorderWidgetButton; do
      # lone opening tag only — the @FIXME comment mentions '<button> element'
      grep -qE '^\s*<button\s*$' "$WEB/src/training/03-non-dry/$b.vue" && vue_left=$((vue_left+1))
    done

    if [ "$php_left" -gt 0 ] || [ "$vue_left" -gt 0 ]; then
      banner "Exercise 03a: the clone report (jscpd over the pasted state)"
      (cd "$ROOT" && pnpm exec jscpd --min-tokens 60 --threshold 0 --reporters consoleFull \
          "$php_file" "$WEB"/src/training/03-non-dry/*.vue 2>&1) | green
    else
      banner "Exercise 03a: clone report skipped"
      echo "Nothing left to compare — every pasted block is gone. (Check out the"
      echo "shipped state again to re-see the report: git checkout -- <the files>.)"
    fi

    banner "Exercise 03b: Pest on app/Training/03NonDry (the net — must be GREEN)"
    if ! php_in_docker vendor/bin/pest app/Training/03NonDry/tests; then
      banner "The safety net is RED — stop refactoring"
      echo "These tests were green when shipped. Whatever you just changed"
      echo "altered behaviour, not just structure. Revert or fix before going on."
      exit 1
    fi

    banner "Exercise 03: verdict"
    if [ "$php_left" -eq 0 ] && [ "$vue_left" -eq 0 ]; then
      echo "  PHP: all three methods delegate — pasted math gone."
      echo "  Vue: all three buttons use BaseButton — pasted markup gone."
      echo
      echo "Exercise 03 complete. The tests never blinked: that was refactoring,"
      echo "not rewriting, and the net is what made it boring. That is the lesson."
      exit 0
    fi
    echo "  PHP: $php_left of 3 pasted blocks remain in Availability.php."
    echo "  Vue: $vue_left of 3 buttons still carry the pasted <button> markup."
    echo
    echo "Every edit is marked @FIXME. Tests must stay green after each one."
    exit 1
    ;;

  04)
    banner "Exercise 04: Pest on app/Training/04NPlusOne (expect 1 RED + 1 todo)"
    if php_in_docker vendor/bin/pest app/Training/04NPlusOne/tests; then
      banner "GREEN — flat query count. Exercise 04 complete."
      echo "Now see it at production scale: pnpm run seed:big, then compare"
      echo "/api/training/slow-orders?page=1 with a deep page in Debugbar."
    else
      banner "RED, as shipped"
      echo "The JSON is correct; the query count is the defect. The failure above"
      echo "IS the N+1 arithmetic: 2 + N lines-queries + N*M widget-queries."
      echo "Fix is one ->with() — README.md walks it, then un-todo the second test."
      exit 1
    fi
    ;;

  05)
    # Verdict from the file state AND the scanner, like 01/03: markers gone
    # means the dangerous calls are gone; opengrep confirms independently.
    php_file="$SERVER/app/Training/05Security/ReportExporter.php"
    ts_file="$WEB/src/training/05-security/pluginRunner.ts"
    left=$(( $(grep -c -- '// --- DELETE FROM HERE' "$php_file" || true) + $(grep -c -- '// --- DELETE FROM HERE' "$ts_file" || true) ))

    banner "Exercise 05a: Opengrep on the two planted files (expect 2 findings)"
    sec_out=$("${COMPOSE[@]}" exec -T tools opengrep scan --config auto \
      server/app/Training/05Security/ReportExporter.php \
      web/src/training/05-security/pluginRunner.ts 2>&1); sec_rc=$?
    printf '%s\n' "$sec_out" | grep -E "❯❯❱|❯❱|Code Finding|findings|^ +[0-9]+┆" | head -20
    findings=$(printf '%s' "$sec_out" | grep -oE "[0-9]+ findings" | grep -oE "^[0-9]+" || echo 0)

    banner "Exercise 05b: the secret that never reaches history"
    cat <<'TXT'
  Run these three lines yourself — the hook refuses the commit, so nothing
  is written to history (Betterleaks scans staged content, not just files):

    printf 'aws_access_key_id = AKIAJ4KXQ7M2NPBT6WRD\naws_secret_access_key = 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\n' > oops.txt
    git add oops.txt && git commit -m "add config"
    git reset HEAD oops.txt && rm oops.txt

  Note what did NOT happen: no CI round trip, no security review queue.
  0.1 seconds, on your machine, before the mistake could travel.
TXT

    banner "Exercise 05: verdict"
    if [ "$left" -eq 0 ] && [ "$findings" -eq 0 ]; then
      echo "  Opengrep: 0 findings — the shell call and the eval are both gone."
      echo
      echo "Exercise 05 complete. Neither bug was a type error, a style problem,"
      echo "or a failing test — every other gate in this repo passes them happily."
      echo "That is the argument for keeping a security scanner."
      exit 0
    fi
    echo "  $findings dangerous call(s) still detected; $left marked block(s) remain."
    echo
    echo "Both @FIXME comments spell out the safe replacement. Fix and rerun."
    exit 1
    ;;

  06)
    banner "Exercise 06: Pest on app/Training/06StateLeak (expect the SECOND request RED)"
    if php_in_docker vendor/bin/pest app/Training/06StateLeak/tests; then
      banner "GREEN — each caller gets their own identity. Exercise 06 complete."
      echo "Nothing about request two ever mentioned Alice. The only reason it"
      echo "could answer 'alice@example.com' was a value left behind by request"
      echo "one, on a process that no longer dies between them."
      exit 0
    fi
    banner "RED, as shipped"
    echo "Read the failure: request one passed. Every gate in this repo passes"
    echo "this class too: the types are right, the style is clean, the"
    echo "controller builds a fresh object every time. Under php-fpm it was"
    echo "genuinely harmless, because the process died and took the static"
    echo "with it. Both @FIXME comments in CustomerContext.php spell out the"
    echo "two edits. README.md walks it."
    exit 1
    ;;

  *)
    usage
    ;;
esac
