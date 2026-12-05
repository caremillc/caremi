<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (
    RepositoryInterface $environment,
    string $basePath
): array {
    return [
        'default' => $environment->get(
            'LOG_CHANNEL',
            'application'
        ),

        'channels' => [
            'application' => [
                'handlers' => [
                    [
                        'driver' => 'file',
                        'path' => $basePath
                            . '/storage/logs/application.log',
                        'level' => $environment->get(
                            'LOG_LEVEL',
                            'info'
                        ),
                        'formatter' => $environment->get(
                            'LOG_FORMATTER',
                            'json'
                        ),
                    ],
                    [
                        'driver' => 'errorlog',
                        'level' => 'error',
                        'formatter' => 'line',
                    ],
                ],
            ],

            'security' => [
                'driver' => 'file',
                'path' => $basePath
                    . '/storage/logs/security.log',
                'level' => 'warning',
                'formatter' => 'json',
            ],

            'errorlog' => [
                'driver' => 'errorlog',
                'level' => 'warning',
                'formatter' => 'line',
            ],

            'null' => [
                'driver' => 'null',
            ],
        ],
    ];
};
