#!/usr/bin/env bash
#
# bin/score.sh — the quality SCORES both stacks track, side by side.
#
# Deliberately advisory: it reports, it never fails. Thresholds are a team
# decision — pick them once you have a few weeks of baseline, then wire the
# numbers you care about into `make check` (design doc, open item 7).
#
# Every command runs in a container. Nothing here reads a tool from the host.

set -u
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE=(docker compose -f "$ROOT/compose.yaml")

printf '\n\033[1m═══ FRONTEND — fallow health ═══\033[0m\n'
"${COMPOSE[@]}" exec -T web pnpm exec fallow health 2>/dev/null \
  | grep -E "Health score|Metrics:|Function size|complexity findings|Large functions" -A1 \
  | head -14

printf '\n\033[1m═══ BACKEND — PhpMetrics ═══\033[0m\n'
"${COMPOSE[@]}" exec -T app \
  ./vendor/bin/phpmetrics --report-summary-json=/tmp/phpmetrics.json app >/dev/null 2>&1
"${COMPOSE[@]}" exec -T app cat /tmp/phpmetrics.json 2>/dev/null \
  | "${COMPOSE[@]}" exec -T tools php bin/_phpmetrics_summary.php

printf '\n\033[1m═══ How to use these ═══\033[0m\n'
cat <<'TXT'
  Nothing here fails a build — yet. That is on purpose: a scoring gate set
  before you have a baseline is a gate the team disables in week two.
  Run this weekly, watch which direction the numbers move, and when the
  team agrees on a floor (say "fallow health >= 85, no critical
  violations"), wire it into `make check` and it becomes real.
TXT
