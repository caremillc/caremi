<?php

declare(strict_types=1);

use Careminate\Cache\Cache;
use Careminate\Cache\Store\ArrayStore;
use Careminate\Cache\Store\FileStore;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ', $message, PHP_EOL;
};
$store = new ArrayStore();
$cache = new Cache($store, static fn (): int => 1000);
$check($cache->set('example', null, 10), 'Store null');
$check($cache->has('example') && $cache->get('example', 'miss') === null, 'Cached null');
$check(!(new Cache($store, static fn (): int => 1010))->has('example'), 'TTL expiration');
$check($cache->remember('answer', static fn (): int => 42) === 42, 'Remember miss');
$check($cache->remember('answer', static fn (): int => 99) === 42, 'Remember hit');
$check($cache->setMultiple(['one' => 1, 'two' => 2]), 'Bulk write');
$check($cache->getMultiple(['one', 'two']) === ['one' => 1, 'two' => 2], 'Bulk read');
$directory = sys_get_temp_dir() . '/careminate-cache-' . bin2hex(random_bytes(8));
if (!mkdir($directory)) {
    throw new RuntimeException('Cannot create temporary cache directory.');
}
try {
    $first = new Cache(new FileStore($directory));
    $second = new Cache(new FileStore($directory));
    $check($first->set('example', ['hello' => 'world']), 'File write');
    $check($second->get('example') === ['hello' => 'world'], 'File persistence');
    $check($second->clear() && !$first->has('example'), 'File clear');
} finally {
    foreach (['cache.json', 'cache.tmp', 'cache.lock'] as $file) {
        if (is_file($directory . '/' . $file)) {
            unlink($directory . '/' . $file);
        }
    }
    rmdir($directory);
}
echo 'Cache smoke test passed.', PHP_EOL;
