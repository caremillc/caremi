<?php

declare(strict_types=1);

use Careminate\Security\Csrf\CsrfTokenManager;
use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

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
    public function abort(): void {}
};
$manager = new SessionManager($store, new SessionOptions());
$tokens = new CsrfTokenManager();
$session = $manager->start(1000);
$token = $tokens->token($session);
if (!$tokens->verify($session, $token) || $tokens->verify($session, 'invalid')) {
    throw new RuntimeException('CSRF verification failed.');
}
$session->save();
$session = $manager->start(1001);
if (!$tokens->verify($session, $token)) {
    throw new RuntimeException('Token persistence failed.');
}
$session->invalidate();
if ($tokens->verify($session, $token)) {
    throw new RuntimeException('Old token survived invalidation.');
}
$session->save();
echo 'CSRF smoke test passed.', PHP_EOL;
