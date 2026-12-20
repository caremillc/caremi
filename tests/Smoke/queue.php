<?php

declare(strict_types=1);

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Driver\SyncDriver;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\JobRunner;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$handler = new class implements JobInterface {
    /** @var array<string, mixed> */
    public array $received = [];
    public function handle(array $payload): void
    {
        $this->received = $payload;
    }
};
$registry = new JobRegistry();
$registry->register('smoke', $handler::class);
$queue = new SyncDriver(new JobFactory($registry), new JobRunner($registry, static fn(string $class): JobInterface => $handler));
$id = $queue->dispatch('smoke', ['message' => 'Careminate']);
if (strlen($id) !== 32 || $handler->received !== ['message' => 'Careminate']) {
    throw new RuntimeException('Queue smoke test failed.');
}
echo "Queue smoke test passed.\n";
