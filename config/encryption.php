<?php

declare(strict_types=1);

use Careminate\Encryption\Exception\EncryptionException;
use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment): array {
    $encoded = $environment->get('APP_PREVIOUS_KEYS', '{}') ?? '{}';
    if (strlen($encoded) > 8192) {
        throw new EncryptionException('Invalid encryption configuration.');
    }
    try {
        $object = json_decode($encoded, false, 8, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new EncryptionException('Invalid encryption configuration.');
    }
    if (!$object instanceof stdClass) {
        throw new EncryptionException('Invalid encryption configuration.');
    }

    $previous = get_object_vars($object);
    if (count($previous) > 16) {
        throw new EncryptionException('Too many previous encryption keys.');
    }
    foreach ($previous as $id => $key) {
        if (preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', (string) $id) !== 1 || !is_string($key) || strlen($key) !== 44) {
            throw new EncryptionException('Invalid encryption configuration.');
        }
    }

    return [
        'active_id' => $environment->get('APP_KEY_ID', 'k1'),
        'key' => $environment->get('APP_KEY'),
        'previous' => $previous,
    ];
};
