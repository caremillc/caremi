<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Migration\Contract\MigrationInterface;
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

$models = new ModelManager(
    $manager,
    new ModelHydrator()
);

$relations = $models->relations();

$directory = dirname(__DIR__, 2)
    . '/database/migrations/';

try {
    foreach ([
        '2026_12_06_000001_create_users_table.php',
        '2026_12_06_000002_create_profiles_table.php',
        '2026_12_07_000001_create_roles_table.php',
        '2026_12_07_000002_create_role_user_table.php',
    ] as $filename) {
        $migration = require $directory . $filename;

        if (!$migration instanceof MigrationInterface) {
            throw new RuntimeException(
                'Invalid smoke-test migration.'
            );
        }

        $migration->up($database);
    }

    $user = $models->create(
        User::class,
        [
            'name' => 'Example User',
            'email' => 'example@example.com',
        ]
    );

    $userId = $user->key();

    if (!is_int($userId)) {
        throw new RuntimeException(
            'Invalid user identifier.'
        );
    }

    $models->create(
        Profile::class,
        [
            'user_id' => $userId,
            'display_name' => 'Example Profile',
        ]
    );

    $role = $models->create(
        Role::class,
        [
            'name' => 'Member',
            'slug' => 'member',
        ]
    );

    $roleId = $role->key();

    if (!is_int($roleId)) {
        throw new RuntimeException(
            'Invalid role identifier.'
        );
    }

    $database->table('role_user')->insert([
        'user_id' => $userId,
        'role_id' => $roleId,
    ]);

    $loaded = $models
        ->query(User::class)
        ->with(['profile', 'roles'])
        ->findOrFail($userId);

    verify(
        $loaded->relationLoaded('profile'),
        'Profile eager loaded'
    );

    verify(
        $loaded->relationLoaded('roles'),
        'Roles eager loaded'
    );

    $profile = $loaded->getRelation('profile');

    verify(
        $profile instanceof Profile,
        'HasOne relationship resolved'
    );

    $roles = $loaded->getRelation('roles');

    verify(
        is_array($roles) && count($roles) === 1,
        'BelongsToMany relationship resolved'
    );

    $nested = $models
        ->query(User::class)
        ->with('profile.user')
        ->findOrFail($userId);

    $nestedProfile = $nested->getRelation('profile');

    verify(
        $nestedProfile instanceof Profile
            && $nestedProfile->relationLoaded('user'),
        'Nested relationship eager loaded'
    );

    $sameProfile = $relations->load(
        $loaded,
        'profile'
    );

    verify(
        $sameProfile === $profile,
        'Relationship cache reused'
    );

    verify(
        $relations
            ->relation($loaded, 'roles')
            ->exists(),
        'Relationship existence verified'
    );

    echo PHP_EOL;

    echo json_encode(
        $loaded,
        JSON_THROW_ON_ERROR
        | JSON_PRETTY_PRINT
    ), PHP_EOL;

    $loaded->forgetRelation('profile');

    verify(
        !$loaded->relationLoaded('profile'),
        'Relationship cache invalidated'
    );

    $models->delete($loaded);

    verify(
        $database->table('role_user')->count() === 0,
        'Pivot rows removed by foreign-key cascade'
    );

    verify(
        $database->table('roles')->count() === 1,
        'Related role preserved'
    );

    verify(
        $database->transactionLevel() === 0,
        'Transaction state clean'
    );

    echo PHP_EOL,
        'Relationship smoke test completed successfully.',
        PHP_EOL;
} finally {
    $manager->disconnectAll();
}
