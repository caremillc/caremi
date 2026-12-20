<?php

declare(strict_types=1);
namespace App\Tests\Feature;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Testing\Http\TestClient;
use PHPUnit\Framework\TestCase;
final class HealthFeatureTest extends TestCase
{
    public function testLiveness(): void
    {
        $app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
        $container = $app->container();
        $client = new TestClient($container->make(KernelInterface::class), $container->make(RequestFactoryInterface::class));
        $response = $client->request('GET', 'http://localhost/health/live');
        self::assertSame(200, $response->status());
        self::assertSame(['status' => 'alive'], $response->json());
        self::assertSame(['no-store'], $response->header('Cache-Control'));
    }
}