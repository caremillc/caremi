#!/usr/bin/env bash
# Run only with an isolated development/staging app and installed dev dependencies.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
test -f composer.lock && test -f vendor/autoload.php
composer validate --strict
composer check-platform-reqs
composer dump-autoload --optimize --strict-psr --strict-ambiguous
php tools/release/check-installed.php "$@"
composer audit
composer audit --locked
for smoke in http-hardening auth-session-hardening crypto-cookie-hardening private-upload-hardening database-security background-hardening communication-hardening deployment-hardening security-integration; do
    php "tests/Smoke/$smoke.php"
done
echo "Release candidate application security verification passed."
