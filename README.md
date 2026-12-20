
# Careminate Application Skeleton

The application skeleton provides the starting structure
for applications built using the Careminate framework.

## Project status

Pre-alpha development.

## Requirements

- PHP 8.4 or later compatible PHP 8.x
- Composer 2

## Local development

The current development configuration requires the
careminate-framework repository to exist alongside
this repository.

Install dependencies:

    composer install

Verify application bootstrap:

    php tests/bootstrap_smoke.php

## License

MIT


# Careminate — Milestone 053-B
## Authentication, Authorization and Session Hardening

Incremental patch for Milestones 035–039 and 053-A. It does not replace the
framework, its Composer configuration, the application bootstrap, or routes.

### Inventory

Complete replacements (merge any local changes first):

- framework/src/Authentication/CredentialGuard.php
- framework/src/Authentication/Hashing/PasswordHasher.php
- framework/src/Authentication/Http/AuthenticationMiddleware.php
- framework/src/Authorization/Http/AuthorizationMiddleware.php
- framework/src/Session/SessionAuthentication.php

New files:

- framework/tests/Unit/Authentication/AuthenticationHardeningTest.php (5 tests)
- framework/tests/Unit/Authorization/AuthorizationHardeningTest.php (3 tests)
- framework/tests/Unit/Session/SessionAuthenticationHardeningTest.php (7 tests)
- application/app/Authentication/SessionLoginAction.php (optional integration)
- application/tests/Smoke/auth-session-hardening.php
- verify-framework.sh

### Install from Git Bash

Back up/commit your existing work in both repositories. Extract the archive
outside the project. If EXTRACTED points at the extracted careminate-053-B
directory, use these commands (adjust the path):

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-053-B"
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp -R "$EXTRACTED/application/app/." app/
cp -R "$EXTRACTED/application/tests/." tests/
```

### Application integration

Retain existing AuthenticationServiceProvider, AccountAuthenticationServiceProvider,
RateLimitingServiceProvider, SessionServiceProvider, CsrfServiceProvider and
AuthorizationServiceProvider registrations. Retain the existing app binding from
IdentityResolverInterface to App\Authentication\AccountIdentityResolver.
The resolver must return only currently active accounts with an exact identifier
type and value. Keep rate-limit storage persistent and writable; do not swap in
ArrayStore in production.

The Basic AuthenticationMiddleware constructor now requires its third argument,
AuthenticationThrottle. ClientIdentifier is optional and defaults to the existing
REMOTE_ADDR implementation. This is an intentional constructor incompatibility
to prevent silently unthrottled HTTP credential checks. Search existing manual
construction sites before upgrading:

```bash
git grep -n 'new AuthenticationMiddleware' || true
cd framework
git grep -n 'new AuthenticationMiddleware' || true
cd ..
```

Resolve it from the existing container after providers register:

```php
$basicAuthentication = new \Careminate\Authentication\Http\AuthenticationMiddleware(
    $container->make(\Careminate\Authentication\AuthenticationManager::class),
    $container->make(\Careminate\Http\ResponseFactory::class),
    $container->make(\Careminate\RateLimiting\AuthenticationThrottle::class),
    $container->make(\Careminate\RateLimiting\Http\ClientIdentifier::class),
);
```

Use it on routes explicitly intended for Basic authentication, not globally.
The request's URI scheme must be HTTPS. Behind a TLS-terminating proxy, configure
the trusted HTTP edge/request factory rather than blindly trusting forwarded
headers. AuthenticationThrottle uses the existing canonical email policy:
trim and lowercase. Ensure account registration/storage and ORM lookup use the
same canonical form; case-sensitive custom usernames require a different policy.
The existing 20/client and 5/account per 300 seconds limits count ALL credential
checks, including successful Basic requests. Consequently Basic is only suitable
for low-frequency credential checks with this policy; do not enable it on a
high-volume API without a separately designed rate-limit policy. Prefer sessions
for repeated authenticated browser requests. Rejecting malformed Basic headers
before checking credentials is not a replacement for upstream request limits.

For browser login, use the included optional App\Authentication\SessionLoginAction.
Resolve it with the container and invoke it from your POST login route with the
PSR-7 ServerRequestInterface:

```php
$login = $container->make(\App\Authentication\SessionLoginAction::class);
// Inside your existing POST route handler:
// return $login($request);
```

The action requires HTTPS, an active SessionMiddleware-managed session,
a single valid X-CSRF-Token header, and a parsed array body with email and
password string fields. The token must first be issued using the existing
CsrfTokenManager::token() in a session-enabled endpoint/form. Configure the
application request parser for the chosen form/JSON encoding. Do not log
request credentials or use GET for login/logout. The response includes a fresh
CSRF token after successful login and is not cacheable. A rate-limited response
is 429 with Retry-After; failure is a generic 401. Malformed body returns 400.
The action does not register new routes or change your existing route URIs.

Recommended browser pipeline order (outer to inner after 053-A security/error
handling): request size policy where appropriate, SessionMiddleware,
SessionIdentityMiddleware, CsrfMiddleware for unsafe routes, then authorization
and the handler. The login action additionally validates the CSRF header itself.
For logout, require POST and CSRF and invoke SessionAuthentication::logout().
The existing SessionMiddleware saves the rotated session after a successful
handler. An already-attached request identity belongs to the current request;
do not use it again after login/logout. Redirect or send a new request.

SessionAuthentication::login() remains available for trusted non-HTTP callers
but is not throttled. Migrate **all** browser credential entry points to
loginThrottled() or the optional action. Search and review your own entry points.
The login method now re-resolves the identity before establishing the session,
so custom guards must have a matching identity resolver. Failed attempts leave
any preexisting session unchanged. Successful login/logout clears session
values and rotates the ID, invalidating the stored CSRF token; the next token()
call generates a fresh one. Re-resolving a missing/disabled/mismatched identity
invalidates the existing session. Existing SessionOptions and NativeSessionHandler
cookie and expiration semantics are retained, not replaced.

AuthorizationMiddleware defaults to a Basic challenge on stateless guests and
omits it when SessionInterface is attached. Explicitly use basicChallenge: false
on session-only routes or true on Basic-only routes where needed. Existing
resource policies remain authoritative: no broad permission fallback for an
object; always load the intended resource server-side, not from client input.

### Validation

From framework root:

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Authentication/AuthenticationHardeningTest.php
php vendor/bin/phpunit tests/Unit/Authorization/AuthorizationHardeningTest.php
php vendor/bin/phpunit tests/Unit/Session/SessionAuthenticationHardeningTest.php
composer style:fix
composer check
composer audit
```

From application root:

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php tests/Smoke/authentication.php
php tests/Smoke/authorization.php
php tests/Smoke/csrf.php
php tests/Smoke/rate-limiting.php
php tests/Smoke/auth-session-hardening.php
php tests/Smoke/http-hardening.php
```

Smoke test uses a separate in-memory SQLite database and in-memory rate limit
and session stores; requires pdo_sqlite and Argon2id. It does not touch the actual
accounts database. The database smoke test assumes the original Milestone 035
accounts migration is present under its original filename. If renamed locally,
adjust that path.

Native cookie/rotation concurrency and TLS proxy behavior require separate
real-HTTP acceptance tests. Verify Secure/HttpOnly/SameSite=Lax cookie attributes
and that a pre-login ID is rejected after rotation. Test login/logout, expiry,
disabled accounts, ownership and throttle responses against the actual app.
Do not disable secure cookies outside an isolated local development environment.

### Validation status

Source interfaces were compared against saved copies of Milestones 035–039
and 053-A. Archive/package integrity checked. PHP and Composer are unavailable
in the package-generation environment, so PHP lint, PHPStan, PHPUnit, application
smoke tests, and CI have not been executed. The 15 new test methods are supplied,
not asserted passing. Final acceptance requires the commands above and actual
HTTP tests; this milestone is not a security audit or production readiness claim.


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



# Careminate — Milestone 053-D
## Filesystem, Upload and Storage Security Hardening

Additive private upload storage, not a replacement for the existing LocalAdapter
or FilesystemServiceProvider. The original adapter's complete source was not
available to inspect, so existing filesystem interfaces and tests are left intact.
This module uses the existing PSR-7, authorization Gate and service provider APIs.

### Inventory

Framework source, all under src/Filesystem/Upload:
- Exception/UploadException.php
- Exception/UploadNotFoundException.php
- StorageKey.php
- UploadPolicy.php
- StoredUpload.php
- PrivateUploadStorage.php
- OwnedUpload.php
- OwnedUploadPolicy.php
- PrivateUploadDownload.php

Tests under tests/Unit/Filesystem/Upload:
- StorageKeyTest.php (2 methods, 10 cases)
- PrivateUploadStorageTest.php (11 methods)
- PrivateUploadDownloadTest.php (5 methods)

Application:
- app/Providers/PrivateUploadServiceProvider.php
- config/uploads.php
- tests/Smoke/private-upload-hardening.php
- verify-framework.sh

### Installation

Commit or back up both application and framework repositories. Extract the archive
outside the project, then copy the additive files from Git Bash:

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-053-D"
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp -R "$EXTRACTED/application/app/." app/
cp -R "$EXTRACTED/application/config/." config/
cp -R "$EXTRACTED/application/tests/." tests/
```

### Private directory and prerequisites

PHP 8.4+, 64-bit, ext-fileinfo, existing Nyholm PSR-7 and authorization
components. Configure PHP upload_max_filesize, post_max_size, max_file_uploads
and upstream request limits; post_max_size must allow multipart overhead.
The module validates one already-parsed UploadedFileInterface, not the entire
HTTP request. Apply authentication, authorization, CSRF and rate limits to the
upload route. Avoid applying 053-A's known-raw-body limit blindly to parsed
multipart bodies; see that milestone's README.

Create a dedicated directory **outside every public document root and web server
alias**. In your XAMPP installation, do not assume anything within htdocs is
private. For example:

```bash
mkdir -p /c/caremi-private/uploads
```

Grant only the application service account and authorized administrators access
using Windows ACLs (Linux: owner-only directory mode 0700, application service
account ownership). Do not let untrusted local users/processes mutate the storage
directory or its ancestors. Do not use network filesystems for this initial
implementation without validating their semantics.

Set the following in your local application environment using your loader's
supported syntax, adapting the path on Linux:

```dotenv
PRIVATE_UPLOAD_ROOT=C:/caremi-private/uploads
PRIVATE_UPLOAD_MAX_BYTES=2097152
```

The root is trusted deployment configuration, never request input. It must exist.
The default per-file limit is 2 MiB; configurable range is 1 byte to 8 MiB.
The limit applies to reads as well, so reducing it may make previously stored
larger files unavailable. Keep PHP memory limits above worst-case bounded buffers
and concurrent requests. Set disk quotas and retention externally.

### Optional application provider

After loading your environment and before registering the new provider, add:

```php
$config->set(
    'uploads',
    (require $basePath . '/config/uploads.php')($environment)
);
```

Register after AuthorizationServiceProvider:

```php
$application->register(
    \App\Providers\PrivateUploadServiceProvider::class
);
```

Keep your existing FilesystemServiceProvider and account authorization provider.
The new provider registers the owner policy once during boot and the storage
and download services. It is optional: the archive does not alter bootstrap
or register a public route.

### Upload integration

Within a login-required, authorized, CSRF-protected POST endpoint, take the
file from the actual PSR-7 request:

```php
$upload = $request->getUploadedFiles()['file'] ?? null;
if (!$upload instanceof \Psr\Http\Message\UploadedFileInterface) {
    return $responses->json(['message' => 'Invalid upload.'], 400);
}
$storage = $container->make(
    \Careminate\Filesystem\Upload\PrivateUploadStorage::class
);
// Call only after checking the upload and permission to create files.
$stored = $storage->store($upload);
```

Persist key, MIME, byte count and sha256 alongside the owner ID obtained from
the authenticated identity, using your existing ORM and transaction boundary.
Do not accept any of these fields, including owner, from the client. No upload
database table or route has been assumed. If persisting the record fails,
remove the newly published file with delete() and handle/log any compensation
failure safely. Filesystem/database writes are not one atomic transaction.
Plan periodic reconciliation of orphan files by a trusted administrator.

store() rejects failed uploads, empty files, a size mismatch, oversize streams,
unreadable/unseekable streams, disallowed detected MIME and mismatched basic
signatures. It ignores original filename and client MIME. Only PNG, JPEG and
PDF are allowed by default, with extensions derived on the server. You can
narrow the MIME list in UploadPolicy. Fileinfo and basic signatures are not
malware detection or full format validation. Scan/quarantine untrusted uploads
and perform format-specific processing where needed before making them
available; no embedded content is executed or served inline by this module.

### Authorized downloads

Load the upload metadata and owner from a trusted database record using its
external record ID; return a generic 404 when it is absent. Reconstruct the
StoredUpload and OwnedUpload objects from that server-side record, never from
client-submitted key, owner, checksum or metadata. Use the authenticated
identity resolved by the existing authentication/session middleware.

```php
$download = $container->make(
    \Careminate\Filesystem\Upload\PrivateUploadDownload::class
);
return $download->respond($identity, $ownedUpload);
```

The owner policy requires strict identity ID equality. A guest, non-owner,
unregistered policy, or missing file receives 404. The response verifies
size and SHA-256 against persistent server-side metadata and uses an attachment
with opaque filename, application/octet-stream, nosniff, and private/no-store.
A storage or integrity failure is not silently converted into success.
Use production generic exception handling (053-C) and do not expose paths.
The checksum detects changes relative to trusted metadata, not an attacker
who can modify both file and database.

Raw read() and delete() are storage primitives and DO NOT authorize. Do not
call them directly from a public route; check permissions first. Store opaque
keys, not absolute paths. Existing LocalAdapter is unchanged.

### Path, symlink, atomicity and cleanup limits

Allowed storage keys are a flat 32-character lowercase hexadecimal identifier
followed by .png, .jpg or .pdf. This excludes traversal, absolute paths,
stream wrappers, Windows alternate data streams, arbitrary filenames and
nested directories. Existing files must be regular and not symbolic links;
hard links are rejected when the platform reports more than one link.
The storage root is canonicalized. PHP path checks cannot guarantee freedom
from TOCTOU attacks, Windows reparse-point variants or directory replacement
by a hostile local writer. The private, exclusively controlled root and its
ancestors are a required security boundary; set restrictive ACLs.

Writes are staged with exclusive fopen x+b and a generated temporary name in
the same directory, flushed and closed, then published with rename after
checking for an existing destination. No partial write is exposed by normal
publication on supported local filesystems. This is not a portable atomic
no-clobber guarantee against concurrent hostile local writers; random 128-bit
names and exclusive directory permissions are required. It is not a power-loss
durability guarantee. Ordinary failure paths attempt temporary-file cleanup;
abrupt process termination may leave .upload-*.tmp files. Clean stale files
only as a trusted maintenance operation with workers stopped or coordinated.
Linux staged files are chmod 0600 before writing; Windows relies on deployment
ACLs. Configure production error display off.

### Framework QA

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Filesystem/Upload
composer style:fix
composer check
composer audit
```

### Application QA

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php -m | grep -i fileinfo
php tests/Smoke/private-upload-hardening.php
php tests/Smoke/http-hardening.php
php tests/Smoke/auth-session-hardening.php
php tests/Smoke/crypto-cookie-hardening.php
```

Smoke test uses an isolated temporary directory, no real files or database.
The symlink test explicitly skips when unavailable (common on Windows).
Also run the suite on Linux, where symlink creation should be supported.
Independently exercise an actual multipart endpoint, reverse proxy/PHP limits,
storage permissions, rejected upload cleanup, authenticated ownership checks,
quarantine/scanning workflow and direct HTTP denial for the private directory.

### Validation status

Archive structure and CRCs checked. The PNG fixture was identified as image/png
using the workspace's file utility. PHP and Composer are unavailable here;
PHP lint, PHPStan, PHPUnit, smoke tests and real-HTTP acceptance remain pending.

Reference: https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html


# Careminate — Milestone 053-F
## Queue, Scheduler, Cache and Background Processing Security Hardening

Incremental patch based on Milestones 040 (cache), 045 (queue), 046–047
(mail/notifications) and 048 (scheduler); preserves the inspected contracts and
existing default constructor arguments. Reconcile your local edits first.

### Inventory

Complete replacements:
- framework/src/Cache/Cache.php
- framework/src/Cache/Store/FileStore.php
- framework/src/Queue/JobEnvelope.php
- framework/src/Queue/JobFactory.php
- framework/src/Queue/JobRegistry.php
- framework/src/Queue/JobRunner.php
- framework/src/Queue/Worker.php
- framework/src/Scheduling/Lock/FileLock.php

New production files:
- framework/src/Cache/CachePayloadCodec.php
- framework/src/Cache/NamespacedCache.php
- framework/src/Queue/JobPayload.php

Tests:
- framework/tests/Fixtures/Cache/CacheHookProbe.php
- framework/tests/Unit/Cache/CacheHardeningTest.php (10)
- framework/tests/Unit/Cache/FileStoreHardeningTest.php (3)
- framework/tests/Unit/Queue/QueueHardeningTest.php (15)
- framework/tests/Unit/Scheduling/FileLockHardeningTest.php (7)

Application: application/tests/Smoke/background-hardening.php
Validation: verify-framework.sh

### Mandatory cache migration consideration

The original Cache uses PHP serialize/unserialize, including arbitrary classes.
This patch replaces those calls with a versioned JSON-based data codec. Old
cache payloads are considered misses; they will never be passed to unserialize.
New cache payloads will not be understood by old PHP-serialization readers.
Coordinate the upgrade: stop or drain old request workers, queue workers and
scheduled tasks that access the same caches, deploy all readers/writers, then
clear disposable cache stores or use a new store directory/namespace. Restart
workers under the new code. Do not blindly delete storage directories, session
data, rate-limit data, scheduler lock state, durable queue rows or user data.
Confirm any data held only in cache is safely reconstructible before clearing.

The intentional value contract change: supported values are null, booleans,
integers, finite floats, binary/UTF-8 strings, arrays, and exact stdClass
snapshots of supported data. Arbitrary class instances, resources, closures,
non-finite floats and cyclic graphs are rejected. Object identity and shared
references are not preserved. This is a deliberate restriction compared with
PSR-16's full serializable-value contract: do not claim full value-type
conformance. Convert domain objects to data arrays or purpose-built DTO
representations before caching and reconstruct them explicitly. Do not
reintroduce unserialize for legacy compatibility.

The codec has a 1 MiB encoded payload ceiling (including prefix and metadata),
16 levels of value nesting and 10,000 nodes, with binary strings represented
using base64. The file store still has its snapshot-level size and item limits.
Cache get/has treat malformed and old-format entries as misses. Null and false
are distinguishable from misses. set() returns false for unsupported values
or backend write failures. Existing expiry and bulk operation semantics remain.

### Installation

Commit/back up both repositories. Extract the archive outside the app.
Adjust EXTRACTED to the actual extracted directory in Git Bash:

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-053-F"
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp -R "$EXTRACTED/application/tests/." tests/
```

No existing tests are intentionally removed. Keep CacheServiceProvider,
QueueServiceProvider, ApplicationQueueServiceProvider, SchedulingServiceProvider
and ApplicationSchedulingServiceProvider registrations. Ensure their private
storage directories exist before resolving services. The FileLock constructor
now checks that its configured directory already exists and is writable; its
path must not be supplied by requests.

### Cache scopes

Use the known CacheInterface binding and the new exact-key wrapper:

```php
$scoped = new \Careminate\Cache\NamespacedCache(
    $container->make(\Careminate\Cache\Contract\CacheInterface::class),
    'tenant.42'
);
$scoped->set('preferences', ['locale' => 'en'], 300);
$preferences = $scoped->get('preferences');
```

The namespace must be chosen by the server from the authorized tenant/user or
application scope. NamespacedCache derives a SHA-256 key from the domain,
namespace, separator and logical key. Its methods are get, set, has, delete,
remember. It deliberately does not implement the PSR cache interface or expose
clear(). Raw shared cache access still bypasses this wrapper; namespacing is
logical isolation rather than an access-control boundary or a cryptographic
integrity guarantee. A caller that can choose a different namespace or write
the underlying store can affect that scope. Do not trust cached authorization
decisions; revalidate permissions and expiry as appropriate. Do not cache
credentials or user secrets in an unencrypted store.

Use exclusive application ownership and ACLs on cache directories outside
public document roots. FileStore rejects known symlink/nonregular/hard-linked
files where the platform exposes those properties, verifies the directory,
opens a lock file, stages a snapshot via an exclusive random temporary file,
flushes/closes it and renames it under the lock. Existing corrupt snapshot
clear behavior is retained. Failed writes attempt to remove the temp file.
Normal same-directory publication on supported local filesystems is not
power-loss durability, a guarantee against hostile local writers or a
distributed lock. Restrict ancestor directories and test Windows/Linux ACLs
and platform-specific reparse-point behavior. Do not remove active lock files.

### Queue payloads / trusted registration

JobRegistry now checks at runtime that a trusted registered class implements
JobInterface and is instantiable. Register only developer-controlled logical
job names and classes, during boot. Never register classes selected by a
request or stored payload. The runner resolves only that mapped handler
class, verifies the returned object matches it, and validates persisted
payloads BEFORE resolving/dispatching the handler.

JobPayload enforces JSON-only scalar/null/array values, top-level string keys,
key length at most 128 bytes, 64 KiB encoded limit, 24 levels and 4,096 value
nodes. Rejects non-finite floats, excessively large payloads and malformed JSON.
Empty legacy [] payloads are accepted for backward compatibility. JSON itself
does not authenticate queue rows; duplicate object member names are not
detected by the PHP decoder. The queue database must be trusted and inaccessible
to untrusted writers. Handlers must continue their job-specific field schema,
authorization, eligibility and idempotency checks. Never dispatch arbitrary
job names from user input, even if registered. The existing mail/notification
payload shapes are retained; review data confidentiality and retention in the
queue database and failed-job administration.

The database store reservation/lease and retry policy are unchanged. Invalid
payloads reserved by the store fail at execution and enter existing release/
retry handling. Invalid counters or malformed DB records that cause reserve()
to throw before a reservation still need administrator investigation; do not
edit or delete live queue rows blindly. A worker/store release or completion
failure propagates. Reservation and retry count checks are not exactly-once
delivery; handlers must be idempotent. A lease can expire while a job is
running, and duplicate execution or a lost reservation remains possible.
Administrative queue retry must be restricted to trusted operators.

### Worker execution and safe diagnostics

Worker retains runOne() and adds runBatch(limit = 100), rejecting limits outside
1–100. The existing queue:work command already caps its batch at 100; it is
unchanged. This is a count bound, not a time or memory timeout. Use a supervised
CLI process with external resource/time limits, restart workers after deploy,
and set a lease longer than the enforced execution deadline plus cleanup
margin. Actual process timeout and signal handling are deployment-specific.
Avoid treating PHP max_execution_time as a reliable cross-platform wall-clock
worker timeout. Use idempotent jobs and safe retry/backoff settings.

Optionally supply the existing PSR logger as a third constructor argument:

```php
$worker = new \Careminate\Queue\Worker(
    $container->make(\Careminate\Queue\Contract\QueueStoreInterface::class),
    $container->make(\Careminate\Queue\JobRunner::class),
    $container->make(\Psr\Log\LoggerInterface::class)
);
```

If using a custom CLI binding, bind the instance before resolving its command.
A failed handler emits only a fixed message, no raw exception, payload, IDs
or reservation token. Logger failures do not prevent release. Monitoring the
log sink and failed jobs is still required. No automatic redaction of unrelated
logs is introduced. Use Milestone 053-C production error settings.

### Scheduler locking

FileLock validates task name, nonnegative bounded minute, root directory and
regular lock files, including rejecting symbolic links and multiple hard
links when reported. Claims are persisted while holding a nonblocking
exclusive flock, before running the task. The lock remains held through the
task. A failed task is not retried in that same minute, and older minutes
are skipped; next scheduled minute may run. This retains prior behavior.
Use private, restricted local storage with trusted ancestors. FileLock is
single-host/cooperating-process protection, not a distributed scheduler or a
guarantee against hostile local writers, reparse points, filesystem races,
crashes or clock changes. Do not delete lock files while a scheduler may be
running. Test real overlapping processes on each target platform.

### Local validation

Framework:
```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Cache
php vendor/bin/phpunit tests/Unit/Queue
php vendor/bin/phpunit tests/Unit/Scheduling
composer style:fix
composer check
composer audit
```

Application:
```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php tests/Smoke/cache.php
php tests/Smoke/queue.php
php tests/Smoke/scheduling.php
php tests/Smoke/background-hardening.php
```

Smoke uses memory cache, a synchronous diagnostic queue and a temporary
scheduler directory; it does not modify persistent jobs or production data.
Existing cache, queue, scheduler, mail and notification tests must continue
to pass except consumers relying on intentionally deprecated arbitrary object
serialization. Symlink tests skip if unsupported on Windows; run Linux CI.
Also verify the actual database-backed queue in an isolated database,
concurrent reservation, supervisor timeouts, duplicate execution/idempotency,
and actual cross-process scheduler/cache locks. Mixed-format cache deployment
and production ACLs must be verified before acceptance.

### Validation status

35 new test methods, one test fixture and one application smoke test supplied.
Inspected the archived implementations, checked PHP file headers, test inventory
and archive CRCs. PHP and Composer are unavailable in the generation workspace;
syntax lint, PHPStan, PHPUnit, smoke tests and CI have not been executed.

References:
- https://www.php.net/manual/en/function.unserialize.php
- https://www.php.net/manual/en/function.flock.php


# Milestone 054 — Release Candidate and Framework Stabilization

Proposed unpublished library version: `0.1.0-RC1` (Git annotated tag `v0.1.0-RC1`); stable target later `0.1.0`. This is a deliberate draft for the existing caremillc/framework 0.1.x-dev line. No tag, push, registry publication, server change or automatic production deployment occurs.

This is an incremental release-tooling overlay for the actual repositories at Milestone 053-I. It does not include or replace framework production files, Composer manifests, lockfiles, app bootstrap, existing CI, routes or database migrations. Apply 053-I separately if not yet merged. The partial earlier archives provide an observed interface inventory (47 archived interfaces plus 12 known core interfaces from earlier integration history) and 27 selected consumer classes, not a complete verified API baseline.

## 1. Install in Git Bash

Commit or back up both repositories. Extract outside your project. Adjust path:

```bash
EXTRACTED="/c/path/to/careminate-054"
cd /c/xampp/htdocs/caremi
mkdir -p framework/tools framework/release tools
cp -R "$EXTRACTED/framework/tools/." framework/tools/
cp -R "$EXTRACTED/framework/release/." framework/release/
cp -R "$EXTRACTED/application/tools/." tools/
```

Review existing files before copying. Copy `framework/.github/workflows/release-candidate.yml` into the *framework repository's* workflow directory only after initial local baseline capture/review, not over the existing ci.yml. Review the pinned GitHub Actions and security updates before activation. The supplied checkout pin is v7.0.1 and setup-php pin is 2.35.5 from their reviewed release references; the setup pin is not claimed to be the newest available. Do not provide production secrets to this PR verification workflow.

## 2. Composer policy and versioning

For the framework retain package `caremillc/framework`, type library, MIT license (use the existing authorized copyright and license file), PSR-4 Careminate → src/, test PSR-4 dev mapping, and existing reviewed require/require-dev/scripts. Target PHP 8.4 and 8.5 on CI with the current development toolchain. The actual composer.json is not available here. No guessed dependencies, copyright, package registry or version field are added.

Composer determines the VCS library version from Git refs: do not hardcode a version in composer.json for this release policy. Existing local path repository mapping 0.1.x-dev may remain for normal development. Do not broaden minimum-stability globally to install a single RC. An exact RC constraint such as `0.1.0-RC1` opts into that candidate. The library's 052 PlatformCheck retains PHP >= 8.5.12 for production preflight, distinct from the framework's PHP 8.4 minimum. PHPUnit 13 supports PHP >= 8.4. Review actual transitive dependency requirements on both CI versions; never use --ignore-platform-reqs to manufacture a successful result.

References: https://getcomposer.org/doc/articles/versions.md, https://getcomposer.org/doc/04-schema.md and https://phpunit.de/announcements/phpunit-13.html.

## 3. First API baseline

From the framework root after the earlier tests pass:

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php tools/release/check-package.php
php tools/release/self-test.php
php tools/release/api-snapshot.php capture > release/api-baseline.candidate.json
```

Review the candidate content and the explicit list in release/api-surfaces.json. Ensure every listed old interface/class still resolves, check named method parameters, protected extension points, return types, defaults/visibility, and public/protected constants against actual prior version/Git evidence. If a required symbol is missing, investigate the real source rather than removing the requirement blindly. If justified, document and review a policy change. The snapshot discovers all source files named *Interface.php by convention, in addition to the minimum required interfaces. Explicitly include other public interfaces/classes intentionally covered by the API freeze.

After reviewing a successful capture, promote to the baseline (only if no existing reviewed baseline exists):

```bash
test ! -e release/api-baseline.json &&
mv release/api-baseline.candidate.json release/api-baseline.json &&
php tools/release/api-snapshot.php check
```

Review and commit the baseline along with policy and tooling. Do not run a new capture automatically in CI — a missing baseline, removed symbol, or changed/added signature is a failure requiring review. Captured public/protected method signatures include names, types, optional/default presence, default scalar/array values, constant reference names, method flags, inherited declarations; properties include type, access and defaults; public/protected constants include values. Object-valued defaults are represented by class only (not constructor arguments or members), property hook bodies, PHPDoc/generics, attributes and behavior are not fully represented. Reflection may load code and evaluate trusted default expressions; run only on the trusted source in an isolated dev checkout, without secrets. Snapshot output must be reviewed for sensitive literal defaults before commitment. The checker is intentionally stricter than semantic compatibility (even additions may fail), and different reflection versions may require deliberate review. Prior archived files do not establish an authoritative historical baseline.

## 4. Framework candidate verification

```bash
cd /c/xampp/htdocs/caremi/framework
composer style:fix
bash tools/release/verify-framework.sh
```

The verifier runs package policy, composer validate --strict, platform requirements, strict optimized autoload (requires current Composer 2 supporting --strict-ambiguous), tooling self-test, API comparison, full PHPUnit, existing composer check, and dependency audits. It does not auto-update/rewrite the baseline or fix style; style:fix is a separate deliberate action. If composer.lock is absent in the library repository, each install/CI run can resolve different allowed dependencies. Record those sets; the application release must have its committed lock. Never treat a network failure of the dependency audit as passing verification.

The new GitHub Actions workflow runs PHP 8.4/8.5 on Ubuntu/Windows with read-only contents permissions, no automatic publication, and no production secrets. Confirm action IDs, runner PHP/Composer versions and extensions in your actual CI. The existing CI may continue as a separate check. See refs https://github.com/actions/checkout/releases and https://github.com/shivammathur/setup-php/releases.

## 5. Local app and exact tagged install

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
bash tools/release/verify-application.sh --local
```

This validates the intended installed package/source binding and runs nine security smokes from 053-I, plus Composer checks/audits. It confirms the loaded Application class originates in the framework package's src/ tree; it cannot prove that a path mirror reflects the latest working tree. Refresh the local path dependency if needed and inspect real resolved files. Run the full existing app tests too.

For a candidate install, keep a disposable app checkout, with no production credentials or services. Configure a trusted authorized VCS/package source, remove the local path repository override in that *disposable checkout only*, and pin `caremillc/framework` to exact `0.1.0-RC1`. Review `composer update caremillc/framework --with-dependencies` output/diff in that checkout; commit the reviewed application lock when approved. The command intentionally changes the lock and may update transitive dependencies; never run it blindly on production. Install from the reviewed lock and run:

```bash
bash tools/release/verify-application.sh --rc "$FRAMEWORK_COMMIT"
```

Set FRAMEWORK_COMMIT to the actual reviewed tag commit SHA first, obtained from the framework checkout with git rev-parse v0.1.0-RC1^{commit}. The RC check refuses Composer path dist and requires exact installed version, installed reference and locked package reference. It checks Composer metadata, not the entire source file hashes or remote registry authenticity. Use trusted package source and review the artifact/commit. It does not install/publish/tag itself.

## 6. Optional local artifact — only after gates and maintainer approval

Use docs/RELEASE-ACCEPTANCE.md, docs/SECURITY-ACCEPTANCE-053-I.md, and docs/UPGRADE-053-TO-054.md. Record CI and staging evidence. Ensure both repositories are committed and clean. Check the remote tag namespace using your authorized remote, ensure the tag is unused; never force-update a released tag. Do not commit vendor/ or real .env/auth.json/secret files. The read-only path scan is not content-based secret scanning.

From the framework checkout, after reviewed verification (commands below are NOT run by the package):

```bash
bash tools/release/review-tree.sh
git tag -a v0.1.0-RC1 -m "Careminate Framework 0.1.0-RC1"
mkdir -p /c/careminate-releases/rc1
bash tools/release/build-candidate.sh /c/careminate-releases/rc1
```

If desired use your existing approved signed-tag practice instead. The builder requires an annotated candidate tag matching HEAD, a clean tree, re-runs local framework gates, and creates a Git archive, SHA-256 file and commit record in an existing exclusive destination outside the checkout. It refuses existing output names. It does not push/tag/publish/deploy. Git archive contains tracked files as governed by your existing .gitattributes; inspect the resulting ZIP to ensure correct distribution content, no private files and usable Composer package. Checksums detect changes but do not authenticate publishers. Review CI tied to this exact commit, confirm install from the tagged VCS candidate in staging, and only then explicitly approve a prerelease publication via your existing process. A private registry/source may need separate authorization. Never publish tokens, keys or app config.

## 7. Current status

Package assembly and static file/script checks only. PHP and Composer are not installed in the generation environment; no actual reflection snapshot, Composer validation, PHPUnit/PHPStan, live dependency audit, GitHub Actions run, release tag, or candidate binary/distribution artifact has been produced. The actual current complete framework/app repositories and Composer manifests are not in the workspace. No claim of API compatibility, security certification or production readiness is made until reviewed gates pass.


# Milestone 055 — Production Readiness and Deployment Certification Preparation

Incremental operations overlay for the existing Careminate minimal app and framework after 053-I and 054. This package intentionally does not change framework production classes, Composer manifests, migrations, route definitions, bootstrap, real data, existing server config or release tags. It contains rehearsal tools, service templates and acceptance runbooks, not an actual production certification.

## Inventory
- application/tools/ops/mysql_rehearsal.py — restricted synthetic staging backup/restore with SHA-256, table inventory and counts.
- application/tools/ops/http_probe.py — bounded HTTPS liveness/readiness/maintenance policy and small latency sample.
- application/tools/ops/verify-readiness.sh — Composer platform/locked audit, deploy:check, exact healthy CLI gate.
- application/tools/ops/tests — 22 standard-library unit tests.
- deployment/systemd — two oneshot services and two timers, inactive examples.
- deployment/mysql-client.cnf.example — reviewed option-file structure (no real credentials).
- docs — database, deployment, monitoring and acceptance runbooks.

## Install only the application tools
From Git Bash after extracting outside the app:

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-055"
mkdir -p tools/ops
cp -R "$EXTRACTED/application/tools/ops/." tools/ops/
```

Review diffs if paths exist. Keep deployment templates/docs outside public and do not copy option files into the public root. Tools use Python 3.10+ standard library and Bash; choose python or py -3 on Windows if needed. Actual database commands require matching MySQL/MariaDB clients and two separately isolated loopback staging instances. No production data, credentials, sockets, or server permissions are included.

## Run local tooling tests (no DB or HTTPS connection)
```bash
cd /c/xampp/htdocs/caremi/tools/ops
python3 -m unittest discover -s tests -v
cd ../..
```
Expected result: 22 tests OK.

## Run staging verification

On a reviewed, synthetic production-like staging app (ordinary Windows/XAMPP deploy:check deliberately fails under 053-H), with application committed lock and 050/052/053-I already merged:

```bash
bash tools/ops/verify-readiness.sh --staging-only
python3 tools/ops/http_probe.py --base-url https://staging.example.invalid --staging-only
```

Replace the placeholder URL with your authorized staging HTTPS base. Tools fail on degraded readiness, unsafe framing/header policy, unexpected maintenance response or configured latency threshold. No live URL is contacted during packaging.

Read docs/DATABASE-REHEARSAL.md for backup/restore commands and safety limits; docs/DEPLOYMENT-REHEARSAL.md for migration/maintenance and rollback sequence; docs/OPERATIONS-MONITORING.md for systemd deployment and metrics. Apply unit files only on a reviewed staging host after adapting account, PHP binary and directories. Never automatically toggle production maintenance or restore real data using this package.

## Integrity and status
Run sha256sum -c SHA256SUMS from the extracted archive root. The unsigned manifest detects changes, not publisher identity. Package assembled from earlier 045, 048, 050, 052 and 053/054 sources and contracts. Python helper tests ran successfully. Framework/app PHP, Composer, real DB restore, actual HTTPS probe, actual OS service activation, representative workload, production deployment and final release sign-off remain pending. Use docs/ACCEPTANCE-055.md for reviewer evidence and deliberate acceptance.



# Milestone 056 — Stable Framework Release and Distribution

**Status: implementation package; release 0.1.0 is a draft, not published or certified.**
Requires Milestones 053-I, 054 and 055 merged and reviewed. This is an incremental overlay,
not a complete framework snapshot. No existing production classes, app bootstrap, migrations,
Composer manifest or Git tags are replaced.

## Inventory
- framework/tools/release/build-stable.sh — gated, local stable archive builder
- framework/tools/release/verify-stable-approval.php — strict release evidence record check
- framework/tools/release/test-stable-approval.sh — synthetic acceptance/rejection tests
- starter/ — independent PHP/Composer PSR-15 sample application and smoke test
- docs/ — draft release notes, public API guide, distribution runbook, acceptance and support policy

## Install framework release tooling

Extract the ZIP outside your app checkout and run in Git Bash:

```bash
cd /c/xampp/htdocs/caremi/framework
EXTRACTED="/c/path/to/careminate-056"
mkdir -p tools/release
cp "$EXTRACTED/framework/tools/release/build-stable.sh" tools/release/
cp "$EXTRACTED/framework/tools/release/verify-stable-approval.php" tools/release/
cp "$EXTRACTED/framework/tools/release/test-stable-approval.sh" tools/release/
bash tools/release/test-stable-approval.sh
git status --short
bash tools/release/verify-framework.sh
```

The last command uses the 054 tools. Review and commit the three new files alongside
the actual release changes, following your existing Git process. Do not create the
stable tag yet. Review docs/ACCEPTANCE.md and docs/DISTRIBUTION.md.

## Local starter

Copy the starter into a **new sibling directory** named caremi-starter beside
the framework repository (for example inside caremi/ for the default relative
path). Do not merge into your existing app. The starter is an intentionally
small fixed-route PSR-15 example; it does not replace the native router, web kernel
or middleware pipeline in your main application.

```bash
cd /c/xampp/htdocs/caremi
mkdir caremi-starter
cp -R "$EXTRACTED/starter/." caremi-starter/
cd caremi-starter
cp .env.example .env
composer config repositories.careminate '{"type":"path","url":"../framework","options":{"versions":{"caremillc/framework":"0.1.x-dev"}}}'
composer require 'caremillc/framework:0.1.x-dev' --no-update
composer update
php tools/release/check-stable-installed.php --local
composer smoke
php -S 127.0.0.1:8080 -t public public/index.php
```

In a separate terminal run the HTTP checks from starter/README.md. If using another
directory layout, change the path repository URL. This local setup is not stable
release validation. For clean stable installs use a fresh copy of the starter and
the reviewed actual VCS remote or registered package.

## Status and integrity

Run `sha256sum -c SHA256SUMS` in the extracted archive. Manifest is unsigned and
detects changes, not identity. Bash syntax, a synthetic missing-tag rejection, manifest JSON and archive integrity
were checked during packaging. Full PHP lint, PHPUnit, Composer dependency resolution,
actual HTTP requests, stable installation and final acceptance require your PHP environment.
No stable release was published, tagged, or pushed.
