<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment,string $basePath): array {
    return [
        'default' => $environment->get(
            'DB_CONNECTION',
            'sqlite'
        ),

        'connections' => [
            'sqlite' => [
                'driver' => 'sqlite',

                'database' => $basePath
                    . '/storage/database/caremi.sqlite',
            ],

            'mysql' => [
                'driver' => 'mysql',

                'host' => $environment->get(
                    'DB_HOST',
                    '127.0.0.1'
                ),

                'port' => $environment->integer(
                    'DB_PORT',
                    3306
                ),

                'database' => $environment->get(
                    'DB_DATABASE',
                    'caremi'
                ),

                'username' => $environment->get(
                    'DB_USERNAME',
                    'caremi'
                ),

                'password' => $environment->get(
                    'DB_PASSWORD',
                    ''
                ),
            ],
        ],

        'migrations' => [
            'path' => $basePath
                . '/database/migrations',

            'lock_path' => $basePath
                . '/storage/database',
        ],
    ];
};
