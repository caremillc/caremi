<?php

declare(strict_types=1);

use App\Models\Account;
use Careminate\Authentication\CredentialGuard;
use Careminate\Authentication\Hashing\PasswordHasher;
use Careminate\Authentication\OrmUserProvider;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
require dirname(__DIR__, 2).'/vendor/autoload.php';
$config = new Repository();
$config->set('database', ['default'=>'testing', 'connections'=>['testing'=>['driver'=>'sqlite','database'=>':memory:']]]);
$db = new ConnectionManager($config);
try {
    $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_12_000001_create_accounts_table.php';
    $migration->up($db->connection());
    $models = new ModelManager($db, new ModelHydrator());
    $hasher = new PasswordHasher();
    $password = bin2hex(random_bytes(24));
    $account = new Account();
    $account->fill(['email'=>'test@example.com']);
    $account->setAttribute('password_hash', $hasher->hash($password));
    $models->save($account);
    $guard = new CredentialGuard(new OrmUserProvider($models, Account::class), $hasher);
    if ($guard->authenticate('test@example.com', $password)?->identifier() !== $account->key() || $guard->authenticate('test@example.com', 'wrong') !== null || $guard->authenticate('missing@example.com', $password) !== null || array_key_exists('password_hash', $account->toArray())) { throw new RuntimeException('Authentication smoke test failed.'); }
    $account->setAttribute('active', false);
    $models->save($account);
    if ($guard->authenticate('test@example.com', $password) !== null) { throw new RuntimeException('Disabled account accepted.'); }
    echo "Authentication smoke test passed.\n";
} finally { $db->disconnectAll(); }
