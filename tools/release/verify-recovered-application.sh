#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
test -f vendor/autoload.php && test -f vendor/bin/phpunit
composer validate --strict
composer check-platform-reqs
composer dump-autoload --optimize --strict-psr --strict-ambiguous
php tests/Smoke/bootstrap-recovery.php
php careminate list
php careminate route:list --json
php careminate schedule:list
php vendor/bin/phpunit --fail-on-warning --fail-on-risky --fail-on-deprecation
echo "Application recovery gates passed; staging and release verification still required."
