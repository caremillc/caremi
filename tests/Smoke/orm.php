<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use App\Services\OrmUserService;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;

require dirname(__DIR__, 2)
    . '/vendor/autoload.php';

function verify(
    bool $condition,
    string $description
): void {
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $description
        );
    }

    echo 'PASS: ',
        $description,
        PHP_EOL;
}

$config = new Repository();

$config->set('database', [
    'default' => 'testing',

    'connections' => [
        'testing' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
    ],
]);

$manager = new ConnectionManager(
    $config
);

$database = $manager->connection();

$models = new ModelManager(
    $manager,
    new ModelHydrator()
);

$basePath = dirname(__DIR__, 2);

try {
    $usersMigration = require $basePath
        . '/database/migrations/'
        . '2026_12_06_000001_create_users_table.php';

    $profilesMigration = require $basePath
        . '/database/migrations/'
        . '2026_12_06_000002_create_profiles_table.php';

    $usersMigration->up($database);

    $profilesMigration->up($database);

    $service = new OrmUserService(
        $models,
        $manager
    );

    $result = $service->createWithProfile(
        'Example User',
        'example@example.com',
        'Example Profile',
        'Example biography'
    );

    $user = $result['user'];

    $profile = $result['profile'];

    verify(
        $user->exists(),
        'User model persisted'
    );

    verify(
        $profile->exists(),
        'Profile model persisted'
    );

    verify(
        $user->key() === 1,
        'Generated primary key cast correctly'
    );

    verify(
        $profile->getAttribute('user_id') === 1,
        'Profile foreign key matches user'
    );

    verify(
        $profile->getAttribute('active') === true,
        'Database default hydrated and cast'
    );

    verify(
        !$user->isDirty(),
        'Original attributes synchronized'
    );

    $user->setAttribute(
        'name',
        'Updated User'
    );

    verify(
        $user->isDirty('name'),
        'Dirty attribute detected'
    );

    $models->save($user);

    verify(
        !$user->isDirty(),
        'Dirty state cleared after save'
    );

    $retrieved = $models
        ->query(User::class)
        ->findOrFail(1);

    verify(
        $retrieved->getAttribute('name')
            === 'Updated User',
        'Updated model retrieved'
    );

    verify(
        $models->query(Profile::class)->count() === 1,
        'Profile query returns correct count'
    );

    echo PHP_EOL;

    echo json_encode(
        $service->findWithProfile(1),
        JSON_THROW_ON_ERROR
        | JSON_PRETTY_PRINT
        | JSON_UNESCAPED_SLASHES
    ), PHP_EOL;

    echo PHP_EOL;

    $models->delete($user);

    verify(
        !$models->query(User::class)->exists(),
        'User deleted'
    );

    verify(
        !$models->query(Profile::class)->exists(),
        'Profile removed through foreign-key cascade'
    );

    verify(
        $database->transactionLevel() === 0,
        'Transaction state is clean'
    );

    echo PHP_EOL,
        'ORM smoke test completed successfully.',
        PHP_EOL;
} finally {
    $manager->disconnectAll();
}
