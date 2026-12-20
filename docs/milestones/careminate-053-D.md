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
