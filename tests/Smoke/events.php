<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use App\Observers\ProfileObserver;
use App\Observers\UserObserver;
use App\Services\OrmUserService;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\ORM\Event\Exception\ModelEventCancelledException;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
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

    echo 'PASS: ', $description, PHP_EOL;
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

$manager = new ConnectionManager($config);

$database = $manager->connection();

$registry = new ModelObserverRegistry();

$registry->observe(
    User::class,
    new UserObserver()
);

$registry->observe(
    Profile::class,
    new ProfileObserver()
);

$events = new ModelEventDispatcher($registry);

$models = new ModelManager(
    $manager,
    new ModelHydrator($events)
);

$service = new OrmUserService(
    $models,
    $manager
);

$directory = dirname(__DIR__, 2)
    . '/database/migrations/';

try {
    foreach ([
        '2026_12_06_000001_create_users_table.php',
        '2026_12_06_000002_create_profiles_table.php',
    ] as $filename) {
        $migration = require $directory . $filename;

        if (!$migration instanceof MigrationInterface) {
            throw new RuntimeException(
                'Invalid smoke-test migration.'
            );
        }

        $migration->up($database);
    }

    $result = $service->createWithProfile(
        '  Example User  ',
        '  EXAMPLE@EXAMPLE.COM  ',
        '  Example Profile  '
    );

    $user = $result['user'];

    $profile = $result['profile'];

    verify(
        $user->getAttribute('name')
            === 'Example User',
        'User name normalized'
    );

    verify(
        $user->getAttribute('email')
            === 'example@example.com',
        'User email normalized'
    );

    verify(
        $profile->getAttribute('display_name')
            === 'Example Profile',
        'Profile display name normalized'
    );

    $profile->setAttribute('city', '   ');

    $models->save($profile);

    verify(
        $profile->getAttribute('city') === null,
        'Blank city normalized to null'
    );

    $user->setAttribute(
        'name',
        '  Updated User  '
    );

    $models->save($user);

    verify(
        $user->getAttribute('name')
            === 'Updated User',
        'Update observer executed'
    );

    try {
        $models->create(
            User::class,
            [
                'name' => 'Invalid User',
                'email' => 'invalid-email',
            ]
        );

        throw new RuntimeException(
            'Invalid email was accepted.'
        );
    } catch (ModelEventCancelledException) {
        verify(
            $models->query(User::class)->count() === 1,
            'Invalid email cancelled before insertion'
        );
    }

    try {
        $service->createWithProfile(
            'Second User',
            'second@example.com',
            '   '
        );

        throw new RuntimeException(
            'Invalid profile was accepted.'
        );
    } catch (ModelEventCancelledException) {
        verify(
            $models->query(User::class)->count() === 1,
            'Profile cancellation rolls back user insertion'
        );

        verify(
            $models->query(Profile::class)->count() === 1,
            'Profile count remains unchanged'
        );
    }

    $raw = $events->withoutEvents(
        fn (): User => $models->create(
            User::class,
            [
                'name' => '  Raw Name  ',
                'email' => 'raw@example.com',
            ]
        )
    );

    verify(
        $raw->getAttribute('name') === '  Raw Name  ',
        'Scoped event suppression works'
    );

    verify(
        !$events->isSuppressed(),
        'Event suppression restored'
    );

    $models->delete($raw);

    $models->delete($user);

    verify(
        !$models->query(User::class)->exists(),
        'Users deleted'
    );

    verify(
        !$models->query(Profile::class)->exists(),
        'Profile cascade remains functional'
    );

    verify(
        $database->transactionLevel() === 0,
        'Transaction state clean'
    );

    echo PHP_EOL,
        'Model events smoke test completed successfully.',
        PHP_EOL;
} finally {
    $manager->disconnectAll();
}
