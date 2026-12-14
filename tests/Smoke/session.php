<?php

declare(strict_types=1);

use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;

require dirname(__DIR__, 2)
    . '/vendor/autoload.php';

$store = new class implements SessionStoreInterface {
    /** @var array<string, mixed> */
    private array $data = [];

    public function start(): array
    {
        return $this->data;
    }

    public function regenerate(): void
    {
        $this->data = [];
    }

    public function commit(array $data): void
    {
        $this->data = $data;
    }

    public function abort(): void
    {
    }
};

$manager = new SessionManager(
    $store,
    new SessionOptions(
        idleSeconds: 60,
        absoluteSeconds: 3600
    )
);

$check = static function (
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo 'PASS: ', $message, PHP_EOL;
};

$session = $manager->start(1000);

$session->put('locale', 'en');
$session->flash('message', 'Saved');
$session->save();

$session = $manager->start(1001);

$check(
    $session->get('locale') === 'en',
    'Persistent session attributes'
);

$check(
    $session->get('message') === 'Saved',
    'Flash message retrieval'
);

$session->save();

$session = $manager->start(1002);

$check(
    $session->get('message') === null,
    'Flash message expiration'
);

$session->invalidate();

$check(
    $session->get('locale') === null,
    'Session invalidation'
);

$session->put('example', true);
$session->save();

$session = $manager->start(1062);

$check(
    $session->get('example') === null,
    'Idle session expiration'
);

$session->save();

echo 'Session smoke test passed.', PHP_EOL;
