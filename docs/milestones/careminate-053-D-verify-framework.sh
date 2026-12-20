#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Filesystem/Upload
composer style:fix
composer check
composer audit
