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
