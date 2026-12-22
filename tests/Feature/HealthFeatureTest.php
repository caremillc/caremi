<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use Careminate\Deployment\MaintenanceMode;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Testing\Http\TestClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HealthFeatureTest extends TestCase
{
    public function testLiveness(): void
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $container = $app->container();
        $temp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'careminate-health-'.bin2hex(random_bytes(12));
        if (!mkdir($temp, 0700)) {
            throw new RuntimeException('Cannot create test maintenance directory.');
        }

        try {
            $container->instance(MaintenanceMode::class, new MaintenanceMode($temp));
            $client = new TestClient(
                $container->make(KernelInterface::class),
                $container->make(RequestFactoryInterface::class),
            );
            $response = $client->request('GET', 'http://localhost/health/live');
            self::assertSame(200, $response->status());
            self::assertSame(['status' => 'alive'], $response->json());
            self::assertSame(['no-store'], $response->header('Cache-Control'));
            self::assertSame(['nosniff'], $response->header('X-Content-Type-Options'));
        } finally {
            rmdir($temp);
        }
    }
}
