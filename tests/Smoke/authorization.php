<?php

declare(strict_types=1);

use App\Models\Account;
use App\Policies\AccountPolicy;
use Careminate\Authentication\Identity;
use Careminate\Authorization\Gate;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$config = new Repository();
$config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
$manager = new ConnectionManager($config);
try {
    $database = $manager->connection();
    $account = new Account();
    $account->synchronizePersistence(['id' => 1, 'email' => 'example@example.test', 'active' => true], $database);
    $registry = new PolicyRegistry();
    $registry->register(Account::class, new AccountPolicy());
    $gate = new Gate($registry);
    if (!$gate->allows(new Identity(1), 'accounts.view', $account) || $gate->allows(new Identity(2), 'accounts.view', $account) || $gate->allows(null, 'accounts.view', $account) || $gate->allows(new Identity(1), 'accounts.update', $account)) { throw new RuntimeException('Authorization smoke test failed.'); }
    echo "Authorization smoke test passed.\n";
} finally { $manager->disconnectAll(); }
