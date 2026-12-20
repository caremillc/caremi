<?php

declare(strict_types=1);

use App\Authentication\AccountIdentityResolver;
use App\Models\Account;
use App\Policies\AccountPolicy;
use Careminate\Authentication\CredentialGuard;
use Careminate\Authentication\Hashing\PasswordHasher;
use Careminate\Authentication\Identity;
use Careminate\Authentication\OrmUserProvider;
use Careminate\Authorization\Gate;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\RateLimiting\AuthenticationThrottle;
use Careminate\RateLimiting\Exception\RateLimitExceededException;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Security\Csrf\CsrfTokenManager;
use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\SessionAuthentication;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verifyHardening(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ', $message, PHP_EOL;
}

$config = new Repository();
$config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
$db = new ConnectionManager($config);
try {
    $migration = require dirname(__DIR__, 2) . '/database/migrations/2026_12_12_000001_create_accounts_table.php';
    $migration->up($db->connection());
    $models = new ModelManager($db, new ModelHydrator());
    $hasher = new PasswordHasher();
    $password = bin2hex(random_bytes(24));
    $account = new Account();
    $account->fill(['email' => 'hardening@example.test']);
    $account->setAttribute('password_hash', $hasher->hash($password));
    $models->save($account);

    $store = new class implements SessionStoreInterface {
        /** @var array<string, mixed> */
        private array $data = [];
        public int $rotations = 0;
        public function start(): array { return $this->data; }
        public function regenerate(): void { $this->data = []; $this->rotations++; }
        public function commit(array $data): void { $this->data = $data; }
        public function abort(): void {}
    };
    $sessions = new SessionManager($store, new SessionOptions());
    $session = $sessions->start(1000);
    $tokens = new CsrfTokenManager();
    $before = $tokens->token($session);
    $auth = new SessionAuthentication(new AccountIdentityResolver($models));
    $guard = new CredentialGuard(new OrmUserProvider($models, Account::class), $hasher);
    $throttle = new AuthenticationThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 1000));
    verifyHardening($auth->loginThrottled($session, $guard, $throttle, 'diagnostic', 'hardening@example.test', $password), 'Throttled login succeeds');
    verifyHardening($store->rotations === 1, 'Session rotated at login');
    verifyHardening(!$tokens->verify($session, $before), 'Pre-login CSRF token discarded');
    $identity = $auth->identity($session);
    verifyHardening($identity !== null && $identity->identifier() === $account->key(), 'Session identity resolved');

    $registry = new PolicyRegistry();
    $registry->register(Account::class, new AccountPolicy());
    $gate = new Gate($registry);
    verifyHardening($gate->allows($identity, 'accounts.view', $account), 'Owner authorized');
    verifyHardening(!$gate->allows(new Identity('different-account'), 'accounts.view', $account), 'Non-owner denied');

    $session->save();
    $account->setAttribute('active', false);
    $models->save($account);
    $session = $sessions->start(1001);
    verifyHardening($auth->identity($session) === null, 'Disabled account loses existing session');
    verifyHardening($store->rotations === 2, 'Disabled account session invalidated');
    verifyHardening($guard->authenticate('hardening@example.test', $password) === null, 'Disabled account cannot authenticate');
    $session->save();

    $session = $sessions->start(1002);
    for ($i = 0; $i < 4; $i++) {
        verifyHardening(!$auth->loginThrottled($session, $guard, $throttle, 'diagnostic', 'hardening@example.test', 'wrong'), 'Failed login rejected');
    }
    $denied = false;
    try {
        $auth->loginThrottled($session, $guard, $throttle, 'diagnostic', 'HARDENING@example.test', 'wrong');
    } catch (RateLimitExceededException $exception) {
        $denied = $exception->result->retryAfter === 300;
    }
    verifyHardening($denied, 'Canonical account throttle enforced');
    $session->save();
    echo 'Authentication and session hardening smoke test passed.', PHP_EOL;
} finally {
    $db->disconnectAll();
}
