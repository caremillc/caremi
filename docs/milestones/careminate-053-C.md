# Careminate — Milestone 053-C
## Cryptography, Cookie and Sensitive Data Hardening

Incremental patch for 041, 042, 053-A and 053-B. Existing encryption ciphertext
format v1, XChaCha20-Poly1305, authenticated contexts, key IDs and cookie legacy
format are retained. No new encryption algorithm or key material is shipped.

### File inventory

Complete framework replacements:
- framework/src/Encryption/EncryptionKey.php
- framework/src/Encryption/KeyRing.php
- framework/src/Encryption/Encrypter.php
- framework/src/Encryption/EncryptionServiceProvider.php
- framework/src/Encryption/Http/EncryptedCookies.php

Additive framework files:
- framework/src/Security/Logging/SecurityEvent.php
- framework/src/Security/Logging/SecurityEventLogger.php
- framework/src/Security/Http/UnhandledExceptionMiddleware.php

Tests:
- framework/tests/Unit/Encryption/CryptographyHardeningTest.php (8)
- framework/tests/Unit/Encryption/EncryptedCookieHardeningTest.php (8)
- framework/tests/Unit/Security/SensitiveDataHardeningTest.php (4)

Application:
- application/config/encryption.php (complete replacement, merge local changes)
- application/tests/Smoke/crypto-cookie-hardening.php
- verify-framework.sh

### Installation

Back up or commit both repositories first. Extract outside the app. Set EXTRACTED
to the extracted careminate-053-C directory and merge any locally edited files.

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-053-C"
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp "$EXTRACTED/application/config/encryption.php" config/encryption.php
cp -R "$EXTRACTED/application/tests/." tests/
```

Retain existing EncryptionServiceProvider and CookieServiceProvider registrations.
No bootstrap or route replacements are shipped. The environment configuration
closure must be evaluated after loading the environment and before resolving
the encrypter. Empty/unconfigured active key is an error, not a default key.

### Key configuration and rotation

APP_KEY must be the canonical 44-character base64 encoding of a random 32-byte
key, with its padding. The all-zero key is rejected; this is not an entropy
test, and human-chosen keys are not safe. Never commit keys to Git or send them
in messages, diagnostic reports or log files.

Use the existing key:generate command in a trusted local terminal to generate
a new key; it prints secret material. Do not run it in a captured CI log.
The encryption configuration is:

- APP_KEY_ID: active key identifier (1–32 ASCII letters/digits/underscore/hyphen).
- APP_KEY: active base64 key.
- APP_PREVIOUS_KEYS: JSON object mapping prior IDs to their prior base64 keys;
  default empty object {}. Use your dotenv loader's supported quoting/escaping.

Configuration refuses malformed JSON, non-object JSON, non-string historical
keys, more than 16 previous keys, duplicate key IDs, and repeated raw material
under different IDs. JSON duplicate member names are not detected by the PHP
decoder; prepare configuration with unique names. Do not silently reuse IDs.

For rotation:
1. Inventory encrypted persisted data and cookies and securely back up keys.
2. Generate a new independently random key and choose a new unused ID.
3. In a coordinated rollout across all readers/writers, distribute the key
   ring before changing the active writer key. Retain the old key under its
   original ID in APP_PREVIOUS_KEYS. Avoid mixed deployments that cannot read
   each other's ciphertext; restart long-running workers after configuration
   changes.
4. Confirm new writes contain the new ID and older encrypted values decrypt.
5. Re-encrypt durable data under the active key with the same context.
6. Retire previous keys only when old data/cookies no longer need them and
   recovery requirements are satisfied. Removing a key makes its ciphertext
   unreadable; loss of a key is not recoverable by the framework.

The patch preserves contexts and wire format. It does not automatically
migrate data, rotate keys, revoke compromised keys, or secure secret storage.
Use separate keys across applications/environments and distinct fixed contexts
for unrelated data. Keep the key vault or environment injection mechanism secure.

### Encrypted cookie integration

Existing get() remains strict (DecryptionException for invalid ciphertext).
getOrNull() is optional for non-authoritative values such as preferences; it
catches only DecryptionException. The application must never treat absent or
invalid identity/authorization cookies as signed in. Existing create() and
get() preserve their original ciphertext context. Encrypted cookie creation
now requires Secure and HttpOnly, even when custom options are supplied.
Choose a different explicitly designed mechanism for script-readable
preferences. Existing ordinary CookieFactory behavior is unchanged.

The new createExpiring()/getExpiring() pair authenticates the expiration time
within the encrypted value. The old API's Max-Age/Expires remains browser-only.
Use the new API for new expiring encrypted values and issue a fresh cookie on
migration; the expiring reader rejects legacy ciphertext without fallback.
Custom test clocks must be synchronized with the CookieFactory clock.

```php
$encryptedCookies = $container->make(
    \Careminate\Encryption\Http\EncryptedCookies::class
);
$cookie = $encryptedCookies->createExpiring(
    '__Host-preference',
    'en',
    3600
);
$response = $container->make(
    \Careminate\Http\Cookie\Contract\CookieJarInterface::class
)->attach($response, $cookie);

$value = $encryptedCookies->getExpiring($request, '__Host-preference');
```

If custom container autowiring does not resolve the optional clock, construct
EncryptedCookies explicitly with EncrypterInterface, CookieFactory and
CookieJarInterface as its first three arguments. Use HTTPS. Default flags
remain Secure, HttpOnly, SameSite=Lax; __Host- requires root path and no Domain.
Cookie replay remains possible until authenticated expiry: this is not a
revocation, session management or authorization mechanism. Keep browser
sessions using the existing session infrastructure.

### Sensitive logging and exception handling

SecurityEventLogger is additive, intentionally NOT a replacement for PSR-3
LoggerInterface. It accepts a fixed SecurityEvent enum and only forwards a
validated numeric HTTP status (100–599). No arbitrary message, credential,
request, trace, exception object, or nested context is forwarded.

```php
$securityEvents = new \Careminate\Security\Logging\SecurityEventLogger(
    $container->make(\Psr\Log\LoggerInterface::class)
);
$securityEvents->record(
    \Careminate\Security\Logging\SecurityEvent::InvalidCookie,
    ['status_code' => 400]
);
```

If your app binds a different PSR logger service, pass that exact logger
instance. For an optional outer exception fallback, construct
UnhandledExceptionMiddleware with the existing ResponseFactory and
SecurityEventLogger instance, then register using the application's middleware
pipeline mechanism. Order: SecurityHeadersMiddleware, UnhandledExceptionMiddleware,
existing ExceptionHandlingMiddleware and the remaining pipeline. Keep existing
domain exception mappings. The fallback handles only uncaught exceptions; it
does NOT remove debug output already rendered by the inner handler or sanitize
other logging code. Keep production app debug disabled, display_errors off,
zend.exception_ignore_args on; configure the existing handler to emit generic
public errors and review all raw exception/error logs. Monitor logging sink
availability separately; the fallback deliberately returns a generic 500 even
if the safe logger fails. Audit all logs, middleware and access log formats for
secret-bearing headers (Cookie, Authorization, Set-Cookie), bodies, keys and
passwords. Do not dump configuration arrays or use var_export on key objects.
This patch cannot prevent all PHP debugging, memory inspection or direct
access to the key's intentional bytes()/export() methods.

### Framework QA

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Encryption/CryptographyHardeningTest.php
php vendor/bin/phpunit tests/Unit/Encryption/EncryptedCookieHardeningTest.php
php vendor/bin/phpunit tests/Unit/Security/SensitiveDataHardeningTest.php
composer style:fix
composer check
composer audit
```

### Application smoke

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php tests/Smoke/cookies.php
php tests/Smoke/encryption.php
php tests/Smoke/crypto-cookie-hardening.php
php tests/Smoke/auth-session-hardening.php
php tests/Smoke/http-hardening.php
```

New smoke uses ephemeral generated keys only; it does not modify real config,
accounts or encrypted storage. Requires ext-sodium and the existing Nyholm
PSR-7 library. Real-HTTP tests should confirm cookie flags, expiration,
rotation, generic errors and absence of secrets in actual configured sinks.
Test every deployed runtime/worker with the rotated key ring.

### Validation status

Reviewed archived milestones 041–042 and 053-A/B. Checked package structure,
file headers and archive CRCs. PHP and Composer are not installed in the
generation workspace; PHP lint, PHPStan, PHPUnit and application tests are
pending local execution. This is a patch, not a completed security audit.

References:
- https://www.php.net/manual/en/function.sodium-crypto-aead-xchacha20poly1305-ietf-encrypt.php
- https://www.php.net/manual/en/function.sodium-crypto-aead-xchacha20poly1305-ietf-decrypt.php
- https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html
