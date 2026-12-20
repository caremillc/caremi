<?php

declare(strict_types=1);

use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\Encrypter;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Encryption\Http\EncryptedCookies;
use Careminate\Encryption\KeyRing;
use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieJar;
use Nyholm\Psr7\ServerRequest;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

function verifyCryptoHardening(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo 'PASS: ', $label, PHP_EOL;
}

$old = EncryptionKey::generate('old');
$active = EncryptionKey::generate('new');
$before = new Encrypter(new KeyRing($old));
$after = new Encrypter(new KeyRing($active, $old));
$payload = $before->encrypt('example', 'smoke');
verifyCryptoHardening($after->decrypt($payload, 'smoke') === 'example', 'Previous key decrypts after rotation');
verifyCryptoHardening(str_starts_with($after->encrypt('example', 'smoke'), 'v1.new.'), 'New encryption uses active key');
$denied = false;
try {
    $after->decrypt($payload, 'other');
} catch (DecryptionException) {
    $denied = true;
}
verifyCryptoHardening($denied, 'Wrong encryption context rejected');

$factory = new CookieFactory(static fn (): int => 1000);
$jar = new CookieJar();
$cookies = new EncryptedCookies($after, $factory, $jar, static fn (): int => 1000);
$cookie = $cookies->createExpiring('__Host-preference', 'en', 30);
$request = (new ServerRequest('GET', 'https://example.test/'))->withCookieParams([$cookie->name => $cookie->value]);
verifyCryptoHardening($cookies->getExpiring($request, $cookie->name) === 'en', 'Expiring cookie round trip');
$later = new EncryptedCookies($after, $factory, $jar, static fn (): int => 1030);
verifyCryptoHardening($later->getExpiring($request, $cookie->name) === null, 'Replayed expired cookie rejected');
$wrongName = (new ServerRequest('GET', 'https://example.test/'))->withCookieParams(['other' => $cookie->value]);
verifyCryptoHardening($cookies->getExpiring($wrongName, 'other') === null, 'Cookie substitution rejected');
verifyCryptoHardening(str_contains($cookie->toHeader(), 'Secure; HttpOnly; SameSite=Lax'), 'Cookie security flags retained');
echo 'Cryptography and cookie hardening smoke test passed.', PHP_EOL;
