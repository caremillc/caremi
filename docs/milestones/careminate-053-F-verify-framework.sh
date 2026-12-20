#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Cache
php vendor/bin/phpunit tests/Unit/Queue
php vendor/bin/phpunit tests/Unit/Scheduling
composer style:fix
composer check
composer audit
