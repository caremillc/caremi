<?php

declare(strict_types=1);

use Careminate\Authentication\Identity;
use Careminate\Authorization\Gate;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\OwnedUpload;
use Careminate\Filesystem\Upload\OwnedUploadPolicy;
use Careminate\Filesystem\Upload\PrivateUploadDownload;
use Careminate\Filesystem\Upload\PrivateUploadStorage;
use Nyholm\Psr7\Factory\Psr17Factory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verifyPrivateUpload(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
    echo 'PASS: ', $label, PHP_EOL;
}

$root = sys_get_temp_dir() . '/caremi-upload-smoke-' . bin2hex(random_bytes(12));
if (!mkdir($root, 0700)) {
    throw new RuntimeException('Smoke directory could not be created.');
}

try {
    $factory = new Psr17Factory();
    $storage = new PrivateUploadStorage($root);
    $data = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf2sAAAAASUVORK5CYII=', true);
    $file = $storage->store($factory->createUploadedFile($factory->createStream($data), strlen($data), UPLOAD_ERR_OK, '../client.php', 'text/plain'));
    verifyPrivateUpload($file->mime === 'image/png', 'Server MIME used instead of client MIME');
    verifyPrivateUpload(preg_match('/\A[0-9a-f]{32}\.png\z/', $file->key) === 1, 'Opaque filename generated');
    verifyPrivateUpload($storage->read($file->key) === $data, 'Stored content round trip');

    $blocked = false;
    try {
        $storage->read('../secret.pdf');
    } catch (UploadException) {
        $blocked = true;
    }
    verifyPrivateUpload($blocked, 'Path traversal rejected');

    $registry = new PolicyRegistry();
    $registry->register(OwnedUpload::class, new OwnedUploadPolicy());
    $download = new PrivateUploadDownload($storage, new Gate($registry), $factory, $factory);
    $record = new OwnedUpload($file, 42);
    verifyPrivateUpload($download->respond(new Identity(7), $record)->getStatusCode() === 404, 'Non-owner denied');
    $response = $download->respond(new Identity(42), $record);
    verifyPrivateUpload($response->getStatusCode() === 200 && (string) $response->getBody() === $data, 'Authorized owner can download');
    verifyPrivateUpload($response->getHeaderLine('Content-Type') === 'application/octet-stream' && $response->getHeaderLine('X-Content-Type-Options') === 'nosniff', 'Safe download headers');
    verifyPrivateUpload($storage->delete($file->key), 'Private file deleted');
    verifyPrivateUpload(scandir($root) === ['.', '..'], 'No temporary files remain');
    echo 'Private upload hardening smoke test passed.', PHP_EOL;
} finally {
    $entries = scandir($root);
    if ($entries !== false) {
        foreach ($entries as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                unlink($root . '/' . $entry);
            }
        }
    }
    rmdir($root);
}
