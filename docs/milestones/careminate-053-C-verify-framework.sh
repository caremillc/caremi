#!/usr/bin/env bash
set -euo pipefail
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Encryption/CryptographyHardeningTest.php
php vendor/bin/phpunit tests/Unit/Encryption/EncryptedCookieHardeningTest.php
php vendor/bin/phpunit tests/Unit/Security/SensitiveDataHardeningTest.php
composer style:fix
composer check
composer audit
