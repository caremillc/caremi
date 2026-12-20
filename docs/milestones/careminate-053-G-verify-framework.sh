#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Mail
php vendor/bin/phpunit tests/Unit/Notification
php vendor/bin/phpunit tests/Unit/Security/Communication
composer style:fix
composer check
composer audit
