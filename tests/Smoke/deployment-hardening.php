<?php

declare(strict_types=1);

use Careminate\Deployment\Check\HttpsConfigurationCheck;
use Careminate\Deployment\Check\PhpRuntimeCheck;
use Careminate\Deployment\Check\PrivatePermissionsCheck;
use Careminate\Deployment\Check\PublicDirectoryCheck;
use Careminate\Deployment\Check\SessionCookieCheck;
use Careminate\Session\SessionOptions;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function requirePass(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

requirePass(PhpRuntimeCheck::accepts('0', '0', '1', '1', '0'), 'Safe PHP flags rejected.');
requirePass(!PhpRuntimeCheck::accepts('1', '0', '1', '1', '0'), 'Unsafe PHP flags accepted.');
echo "PASS: PHP runtime policy\n";

requirePass(HttpsConfigurationCheck::accepts('https://caremi.example.invalid'), 'HTTPS URL rejected.');
requirePass(!HttpsConfigurationCheck::accepts('http://caremi.example.invalid'), 'HTTP URL accepted.');
requirePass(!HttpsConfigurationCheck::accepts('https://user:pass@caremi.example.invalid'), 'URL credentials accepted.');
requirePass((new SessionCookieCheck(new SessionOptions()))->check(), 'Secure cookie rejected.');
requirePass(!(new SessionCookieCheck(new SessionOptions(secure: false)))->check(), 'Insecure cookie accepted.');
echo "PASS: HTTPS and session policy\n";

requirePass(PrivatePermissionsCheck::secretModeAllowed(0640), 'Private secret mode rejected.');
requirePass(!PrivatePermissionsCheck::secretModeAllowed(0644), 'Public secret mode accepted.');
requirePass(!PrivatePermissionsCheck::directoryModeAllowed(0755), 'Public storage mode accepted.');
echo "PASS: Permission policy\n";

$root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'caremi-deployment-'.bin2hex(random_bytes(8));
if (!mkdir($root, 0700)) {
    throw new RuntimeException('Cannot create test root.');
}
try {
    if (!mkdir($root.'/public', 0700) || file_put_contents($root.'/public/index.php', '<?php') === false) {
        throw new RuntimeException('Cannot create public fixture.');
    }
    if (PHP_OS_FAMILY !== 'Windows') {
        chmod($root.'/public/index.php', 0600);
    }
    $check = new PublicDirectoryCheck($root);
    requirePass($check->check(), 'Valid public directory rejected.');
    if (file_put_contents($root.'/public/.env', 'EXAMPLE=fixture') === false) {
        throw new RuntimeException('Cannot create secret fixture.');
    }
    requirePass(!$check->check(), 'Public secret accepted.');
    echo "PASS: Public directory exposure policy\n";
} finally {
    if (is_file($root.'/public/.env')) {
        unlink($root.'/public/.env');
    }
    if (is_file($root.'/public/index.php')) {
        unlink($root.'/public/index.php');
    }
    if (is_dir($root.'/public')) {
        rmdir($root.'/public');
    }
    rmdir($root);
}

echo "Deployment hardening smoke test passed.\n";
