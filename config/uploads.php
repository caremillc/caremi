<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment, ?string $basePath = null): array {
    $basePath ??= dirname(__DIR__);
    $root = $environment->get('PRIVATE_UPLOAD_ROOT', 'storage/private');
    $raw = $environment->get('PRIVATE_UPLOAD_MAX_BYTES', '2097152');
    if (!is_string($root) || trim($root) === '' || str_contains($root, "\0")
        || !is_string($raw) || preg_match('/\A[1-9][0-9]{0,6}\z/', $raw) !== 1
        || (int) $raw > 8388608) {
        throw new LogicException('Invalid private upload configuration.');
    }

    // Normalize separators, then distinguish rooted and drive-absolute paths.
    $root = str_replace('\\', '/', $root);
    if (preg_match('/\A[A-Za-z]:[^\/]/', $root) === 1 || preg_match('/\A[A-Za-z]:\z/', $root) === 1) {
        throw new LogicException('Drive-relative storage paths are unsupported.');
    }
    if (!str_starts_with($root, '/') && preg_match('/\A[A-Za-z]:\//', $root) !== 1) {
        $root = rtrim($basePath, '/\\').DIRECTORY_SEPARATOR.$root;
    }

    return ['root' => $root, 'max_bytes' => (int) $raw];
};
