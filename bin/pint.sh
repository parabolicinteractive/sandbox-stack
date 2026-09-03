#!/bin/sh
# Stand-in for a local Pint binary. An editor points its Pint setting here and
# gets container Pint, so nothing needs PHP 8.3 on the host and every editor
# uses its own native Pint support rather than a generic formatter plugin.
#
# Arguments and exit code pass straight through, so this behaves like the real
# thing: `bin/pint.sh --test`, `bin/pint.sh --dirty`, `bin/pint.sh some/file.php`.
#
# The translation below is the whole reason this file exists. An editor knows
# only host paths, and /Users/you/.../server/app/Foo.php names nothing inside
# the container, where that file is /var/www/server/app/Foo.php. Passing a host
# path through unmapped makes Pint report that it cannot find the file.
#
# `docker compose exec` addresses the `app` service rather than a container
# name. Container names are derived (project + service + index) and change when
# the project is renamed or booted through a parent compose file; the service
# name is written down in compose.yaml and does not.
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

# Rebuild the argument list, mapping any host path under ./server onto its
# container location. Appending to "$@" and shifting the original off is the
# POSIX way to rewrite arguments without an array.
for arg do
    case $arg in
        "$ROOT"/server/*) set -- "$@" "/var/www/server${arg#"$ROOT"/server}" ;;
        "$ROOT"/server)   set -- "$@" "/var/www/server" ;;
        *)                set -- "$@" "$arg" ;;
    esac
    shift
done

exec docker compose -f "$ROOT/compose.yaml" exec -T app ./vendor/bin/pint "$@"
