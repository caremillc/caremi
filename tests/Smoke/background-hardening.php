<?php

declare(strict_types=1);

use Careminate\Cache\Cache;
use Careminate\Cache\CacheItem;
use Careminate\Cache\NamespacedCache;
use Careminate\Cache\Store\ArrayStore;
use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Driver\SyncDriver;
use Careminate\Queue\Exception\QueueException;
use Careminate\Queue\JobEnvelope;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\JobRunner;
use Careminate\Queue\RetryPolicy;
use Careminate\Scheduling\Lock\FileLock;
use Careminate\Scheduling\TaskStatus;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verifyBackgroundHardening(bool $result, string $message): void
{
    if (!$result) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ', $message, PHP_EOL;
}

$store = new ArrayStore();
$cache = new Cache($store, static fn (): int => 1000);
verifyBackgroundHardening($cache->set('value', ['count' => 1.0, 'null' => null, 'binary' => "\0\xff"]), 'Safe cache encoding');
verifyBackgroundHardening($cache->get('value') === ['count' => 1.0, 'null' => null, 'binary' => "\0\xff"], 'Cache types preserved');
$store->write('legacy', new CacheItem('O:8:"stdClass":0:{}', null), 1000);
verifyBackgroundHardening($cache->get('legacy', 'miss') === 'miss' && !$cache->has('legacy'), 'Legacy serialized payload rejected');
$first = new NamespacedCache($cache, 'scope.one');
$second = new NamespacedCache($cache, 'scope.two');
$first->set('value', 'one');
$second->set('value', 'two');
$first->delete('value');
verifyBackgroundHardening(!$first->has('value') && $second->get('value') === 'two', 'Cache namespaces isolated');

$handler = new class implements JobInterface {
    /** @var array<string, mixed> */
    public array $payload = [];
    public function handle(array $payload): void { $this->payload = $payload; }
};
$registry = new JobRegistry();
$registry->register('smoke', $handler::class);
$runner = new JobRunner($registry, static fn (string $class): JobInterface => $handler);
$queue = new SyncDriver(new JobFactory($registry), $runner);
$id = $queue->dispatch('smoke', ['value' => 42]);
verifyBackgroundHardening(strlen($id) === 32 && $handler->payload === ['value' => 42], 'Registered job executes');
$blocked = false;
try {
    $runner->run(new JobEnvelope($id, 'smoke', str_repeat('x', 65537), 1, new RetryPolicy()));
} catch (QueueException) {
    $blocked = true;
}
verifyBackgroundHardening($blocked && $handler->payload === ['value' => 42], 'Oversized persisted job rejected');

$directory = sys_get_temp_dir() . '/caremi-schedule-smoke-' . bin2hex(random_bytes(12));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create scheduler smoke directory.');
}
try {
    $lock = new FileLock($directory);
    $calls = 0;
    $task = static function () use (&$calls): void { $calls++; };
    verifyBackgroundHardening($lock->execute('smoke', 1000, $task) === TaskStatus::Completed, 'Scheduler claim acquired');
    verifyBackgroundHardening(new FileLock($directory)->execute('smoke', 1000, $task) === TaskStatus::Skipped && $calls === 1, 'Duplicate scheduler claim blocked');
} finally {
    foreach (glob($directory . '/*.lock') ?: [] as $file) {
        unlink($file);
    }
    rmdir($directory);
}
echo 'Background processing hardening smoke test passed.', PHP_EOL;
