<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment): array {
    $root = $environment->get('PRIVATE_UPLOAD_ROOT');
    $raw = $environment->get('PRIVATE_UPLOAD_MAX_BYTES', '2097152');
    if (!is_string($root) || $root === '' || !is_string($raw)
        || preg_match('/\A[1-9][0-9]{0,6}\z/', $raw) !== 1 || (int) $raw > 8388608) {
        throw new LogicException('Invalid private upload configuration.');
    }
    return ['root' => $root, 'max_bytes' => (int) $raw];
};
