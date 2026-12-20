<?php

declare(strict_types=1);

use App\Models\Account;
use App\Services\AccountReadService;
use Careminate\Authentication\Identity;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\Security\DatabaseSecurityException;
use Careminate\Database\Security\WritableAttributes;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verifyDatabaseSecurity(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
    echo 'PASS: ', $label, PHP_EOL;
}

$config = new Repository();
$config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
$db = new ConnectionManager($config);

try {
    $migration = require dirname(__DIR__, 2) . '/database/migrations/2026_12_12_000001_create_accounts_table.php';
    $connection = $db->connection();
    $migration->up($connection);
    $models = new ModelManager($db, new ModelHydrator());

    $first = new Account();
    $first->fill(['email' => 'first@example.test']);
    $first->setAttribute('password_hash', 'diagnostic-value-not-a-real-hash');
    $models->save($first);
    $second = new Account();
    $second->fill(['email' => 'second@example.test']);
    $second->setAttribute('password_hash', 'diagnostic-value-not-a-real-hash');
    $models->save($second);
    $id = $first->key();
    $other = $second->key();
    if ($id === null || $other === null) {
        throw new RuntimeException('Test account keys missing.');
    }

    verifyDatabaseSecurity($connection->table('accounts')->where('email', '=', "' OR '1'='1")->count() === 0, 'SQL-like value does not broaden query');
    verifyDatabaseSecurity($connection->table('accounts')->count() === 2, 'Account table remains intact');

    $reader = new AccountReadService($models);
    $result = $reader->findForIdentity(new Identity($id), $id);
    verifyDatabaseSecurity($result === ['id' => $id, 'email' => 'first@example.test'], 'Owner receives approved public account attributes');
    verifyDatabaseSecurity($reader->findForIdentity(new Identity($id), $other) === null, 'Other account cannot be read');

    $denied = false;
    try {
        new WritableAttributes(['email'])->apply($first, ['email' => 'changed@example.test', 'active' => false]);
    } catch (DatabaseSecurityException) {
        $denied = true;
    }
    verifyDatabaseSecurity($denied && $first->getAttribute('email') === 'first@example.test', 'Protected input rejected before assignment');

    $rolledBack = false;
    try {
        $connection->transaction(static function (ConnectionInterface $database) use ($id): void {
            $database->table('accounts')->where('id', '=', $id)->update(['email' => 'rollback@example.test']);
            throw new RuntimeException('diagnostic rollback');
        });
    } catch (RuntimeException) {
        $rolledBack = true;
    }
    verifyDatabaseSecurity($rolledBack && $models->query(Account::class)->findOrFail($id)->getAttribute('email') === 'first@example.test', 'Transaction rollback preserves prior value');
    verifyDatabaseSecurity(!$connection->transactions()->isFailed(), 'Transaction state clean after rollback');
    echo 'Database security hardening smoke test passed.', PHP_EOL;
} finally {
    $db->disconnectAll();
}
