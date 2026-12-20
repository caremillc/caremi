#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
composer style:fix
composer check
composer audit
