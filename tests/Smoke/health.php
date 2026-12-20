<?php

declare(strict_types=1);

use Careminate\Health\HealthManager;
use Careminate\Health\HealthStatus;
use Careminate\Health\Check\EnvironmentCheck;
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$manager = new HealthManager();
$manager->register('php', static fn (): EnvironmentCheck => new EnvironmentCheck(['json']));
if ($manager->report()->status() !== HealthStatus::Healthy) { throw new RuntimeException('Healthy check failed.'); }
$manager->register('optional', static fn (): EnvironmentCheck => new EnvironmentCheck(['careminate_nonexistent_extension']), false);
if ($manager->report()->status() !== HealthStatus::Degraded) { throw new RuntimeException('Degraded check failed.'); }
$manager->register('critical', static fn (): EnvironmentCheck => throw new RuntimeException('private diagnostic'));
if ($manager->report()->status() !== HealthStatus::Unhealthy) { throw new RuntimeException('Critical check failed.'); }
echo "Health smoke test passed.\n";
