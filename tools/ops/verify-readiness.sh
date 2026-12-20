#!/usr/bin/env bash
# Use only on a production-like STAGING host with synthetic fixtures.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
if [[ "$#" -ne 1 || "$1" != "--staging-only" ]]; then
    echo "Usage: bash tools/ops/verify-readiness.sh --staging-only" >&2
    exit 2
fi
test -f careminate && test -f composer.lock && test -f vendor/autoload.php
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
php careminate deploy:check
# Milestone 050 exits 0 for degraded, so treat anything except unambiguously healthy as failure.
if ! health="$(php careminate health:check)"; then
    echo "CLI health command failed; inspect privately." >&2
    exit 1
fi
health="${health//$'\r'/}"
if [[ "$(printf '%s\n' "$health" | grep -c '^Overall:' || true)" != 1 ]] ||
   ! printf '%s\n' "$health" | grep -qx 'Overall: healthy'; then
    echo "Overall health is not healthy; inspect privately." >&2
    exit 1
fi
echo "Staging CLI readiness passed."
