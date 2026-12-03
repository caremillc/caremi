<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

$app = require dirname(__DIR__) . '/bootstrap/app.php';

if (!$app instanceof Application) {
    throw new RuntimeException(
        'Bootstrap did not return an Application.'
    );
}

if ($app->basePath() !== realpath(dirname(__DIR__))) {
    throw new RuntimeException(
        'Application base path is incorrect.'
    );
}

$missingPath = dirname(__DIR__)
    . '/__careminate_missing_directory__';

if (is_dir($missingPath)) {
    throw new RuntimeException(
        'The negative-test directory unexpectedly exists.'
    );
}

try {
    new Application($missingPath);

    throw new RuntimeException(
        'Invalid base path was accepted.'
    );
} catch (InvalidArgumentException) {
    // Expected: invalid roots must fail explicitly.
}

fwrite(
    STDOUT,
    "Careminate bootstrap smoke test passed.\n"
);