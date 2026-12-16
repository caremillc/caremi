<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (
    RepositoryInterface $environment
): array {
    $previous = json_decode(
        $environment->get(
            'APP_PREVIOUS_KEYS',
            '{}'
        ) ?? '{}',
        true,
        8,
        JSON_THROW_ON_ERROR
    );

    return [
        'active_id' => $environment->get(
            'APP_KEY_ID',
            'k1'
        ),

        'key' => $environment->get(
            'APP_KEY'
        ),

        'previous' => $previous,
    ];
};
