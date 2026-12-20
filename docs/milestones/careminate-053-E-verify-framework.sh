#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Database/Security
composer style:fix
composer check
composer audit
