<?php

declare(strict_types=1);
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use Careminate\Deployment\MaintenanceMode;
use Careminate\Deployment\DeploymentManager;
use Careminate\Deployment\Contract\DeploymentCheckInterface;
$dir = sys_get_temp_dir() . '/caremi-' . bin2hex(random_bytes(8));
if (!mkdir($dir, 0700)) { throw new RuntimeException('Cannot create test directory.'); }
$mode = new MaintenanceMode($dir);
try {
    if ($mode->active()) { throw new RuntimeException('Unexpected maintenance.'); }
    $mode->enable(); $mode->enable();
    if (!(new MaintenanceMode($dir))->active()) { throw new RuntimeException('Missing marker.'); }
    $mode->disable(); $mode->disable();
    if ($mode->active()) { throw new RuntimeException('Marker retained.'); }
    $manager = new DeploymentManager();
    if ($manager->report()->passed()) { throw new RuntimeException('Empty report passed.'); }
    $manager->register('ok', static fn (): DeploymentCheckInterface => new class implements DeploymentCheckInterface { public function check(): bool { return true; } });
    if (!$manager->report()->passed()) { throw new RuntimeException('Check failed.'); }
    $manager->register('bad', static function (): DeploymentCheckInterface { throw new RuntimeException('secret'); });
    if ($manager->report()->passed()) { throw new RuntimeException('Failure ignored.'); }
} finally { $mode->disable(); rmdir($dir); }
echo "Deployment smoke test passed.\n";
