<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function ( RepositoryInterface $environment, string $basePath): array {
    return [
        'default' => $environment->get(
            'FILESYSTEM_DISK',
            'local'
        ),

        'disks' => [
            'local' => [
                'driver' => 'local',
                'root' => $basePath
                    . '/storage/app',
            ],

            'reports' => [
                'driver' => 'local',
                'root' => $basePath
                    . '/storage/reports',
            ],

            'private' => [
                'driver' => 'local',
                'root' => $basePath
                    . '/storage/private',
            ],
        ],
    ];
};
