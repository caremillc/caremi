#!/usr/bin/env bash
# Run from the LOCAL development application root.
set -euo pipefail
test -f composer.json && test -f vendor/autoload.php && test -f composer.lock
composer dump-autoload
composer check-platform-reqs
composer audit
composer audit --locked
for test in \
    http-hardening \
    auth-session-hardening \
    crypto-cookie-hardening \
    private-upload-hardening \
    database-security \
    background-hardening \
    communication-hardening \
    deployment-hardening \
    security-integration; do
    php "tests/Smoke/${test}.php"
done
echo "Application security smoke suite passed."
