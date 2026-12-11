<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\OrmUserService;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verify(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $description);
    }
    echo 'PASS: ', $description, PHP_EOL;
}

$config = new Repository();
$config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
$manager = new ConnectionManager($config);
$database = $manager->connection();
$models = new ModelManager($manager, new ModelHydrator());
$service = new OrmUserService($models, $manager);
try {
    foreach (['2026_12_06_000001_create_users_table.php', '2026_12_06_000002_create_profiles_table.php', '2026_12_07_000001_create_roles_table.php', '2026_12_07_000002_create_role_user_table.php'] as $filename) {
        $migration = require dirname(__DIR__, 2) . '/database/migrations/' . $filename;
        if (!$migration instanceof MigrationInterface) {
            throw new RuntimeException('Invalid migration.');
        }
        $migration->up($database);
    }
    for ($i = 1; $i <= 25; ++$i) {
        $service->createWithProfile('User ' . $i, 'user' . $i . '@example.com', 'Profile ' . $i);
    }
    $items = $service->all();
    verify(count($items) === 25, 'Collection contains 25 users');
    verify($items->first()?->key() === 1 && $items->last()?->key() === 25, 'Collection boundaries');
    $even = $items->filter(static function (User $user): bool {
        $id = $user->key();
        return is_int($id) && $id % 2 === 0;
    });
    verify(count($even) === 12 && count($items) === 25, 'Non-destructive filtering');
    $first = $service->paginate(10, 1);
    $second = $service->paginate(10, 2);
    $third = $service->paginate(10, 3);
    verify($first->total() === 25 && $first->lastPage() === 3, 'Total and last page');
    verify(count($first) === 10 && $second->items()->first()?->key() === 11, 'Page size and offset');
    verify(count($third) === 5 && $third->from() === 21 && $third->to() === 25, 'Partial last page');
    foreach ($second->items() as $user) {
        verify($user->relationLoaded('profile') && $user->relationLoaded('roles'), 'Eager-loaded page model');
    }
    $missing = $service->paginate(10, 99);
    verify($missing->isOutOfRange() && $missing->items()->isEmpty(), 'Out-of-range page');
    verify($service->searchByName('User 15')->total() === 1, 'Filtered pagination');
    $query = $models->query(User::class)->orderBy('id');
    $query->paginate(5, 2);
    verify(count($query->get()) === 25, 'Query state preserved');
    echo json_encode($third, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
    verify($database->transactionLevel() === 0, 'Transaction state clean');
    echo 'Collection and pagination smoke test completed successfully.', PHP_EOL;
} finally {
    $manager->disconnectAll();
}
