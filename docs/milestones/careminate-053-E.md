# Careminate — Milestone 053-E
## Database, ORM and SQL Security Hardening

This additive implementation uses the existing ModelManager, ModelQuery,
Schema Identifier, ConnectionInterface, authentication identity and ORM
serialization APIs recovered from milestones 031-R, 034 and 035. The complete
current connection driver, query builder, Model and ModelManager sources were
not available. No replacements to those classes or existing tests are shipped.
This is a hardening layer and a regression suite, not a claim that all existing
query paths have been audited or that all injection bugs have been fixed.

### Inventory

Framework source under src/Database/Security:
- DatabaseSecurityException.php
- QueryFieldMap.php
- ScopedModelReader.php
- WritableAttributes.php
- PublicModelProjection.php
- DatabaseFailureCategory.php

One fixture: tests/Fixtures/Database/Security/SecurityRecord.php.

Tests under tests/Unit/Database/Security:
- QueryFieldMapTest.php (5 methods, 11 cases)
- DatabaseFailureCategoryTest.php (4 methods)
- DatabaseSecurityIntegrationTest.php (16 methods)
- NativePreparedReadTest.php (1 method)

Application:
- app/Services/AccountReadService.php
- tests/Smoke/database-security.php
- verify-framework.sh

### Installation

Commit or back up both repositories. Extract outside the application.
From Git Bash, adjust EXTRACTED to the actual extracted directory:

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-053-E"
cp -R "$EXTRACTED/framework/src/." framework/src/
cp -R "$EXTRACTED/framework/tests/." framework/tests/
cp -R "$EXTRACTED/application/app/." app/
cp -R "$EXTRACTED/application/tests/." tests/
```

No Composer changes, database migrations, service providers, route replacements
or bootstrap changes are required. Existing database/ORM service providers and
authentication identity resolution must continue to be registered. The optional
account read service can be autowired through the existing container.

### Dynamic fields and SQL parameters

QueryFieldMap maps public filter and order names to explicitly approved physical
column names. It accepts only simple unqualified identifiers in its trusted
configuration and invokes the existing schema Identifier validator. It does not
accept arbitrary SQL expressions, qualified names, operators or fragments.
Only ASC and DESC are allowed as user-selected sort directions; case is
normalized without accepting trailing SQL or whitespace.

```php
$fields = new \Careminate\Database\Security\QueryFieldMap(
    ['name' => 'title'],
    ['latest' => 'id']
);
```

The application's allowed field configuration must be trusted and cannot come
from the HTTP request. Do not allow filtering or sorting by passwords, secrets
or other inaccessible attributes: even filtering or ordering can disclose
information about these attributes.

Pass values through existing builder methods, never concatenate them with SQL:

```php
$records = $database->table('security_records')
    ->where('title', '=', $validatedName)
    ->orderBy($fields->sort($validatedSort), 'ASC')
    ->get();
```

For raw SQL, use only fixed developer-owned templates with the existing driver's
documented binding API. Do not try to sanitize arbitrary SQL strings or use a
regex to declare raw SQL safe. PDO placeholders bind values, not table names,
columns or keywords. A standalone reference test demonstrates native prepared
PDO queries with bindValue on an isolated SQLite database. It is not an
additional production connection layer, and must not be used to bypass the
Careminate connection or transaction manager. Inspect the actual MySQL PDO
driver configuration (including native prepares and multi-statement controls)
and test it in a disposable MySQL database before production. This milestone
does not modify driver settings whose existing contracts are unavailable.

### Ownership-scoped reads

Example using a hypothetical application model Document (not shipped):

```php
$reader = new \Careminate\Database\Security\ScopedModelReader(
    $container->make(\Careminate\Database\ORM\ModelManager::class),
    \App\Models\Document::class,
    'owner_id',
    new \Careminate\Database\Security\QueryFieldMap(
        ['name' => 'title'],
        ['id' => 'id']
    )
);
$record = $reader->find($identity, $requestedId);
$records = $reader->list($identity, ['name' => $validatedName], 'id', 'DESC', 25);
```

The identity must come from successful server-side authentication; never
construct it from a user-supplied owner ID. Resolve current account eligibility
and route authorization using your existing guard/session/Gate. The reader adds
an AND ownership condition before querying, allows only equality filters and
whereNull, and returns results rather than handing out the mutable builder.
It then checks hydrated owner IDs by strict equality to avoid SQL coercion or
case-insensitive collation widening access. Configure the ORM cast and identity
ID type identically (for example integer foreign keys for integer identities).
Mismatched rows are excluded; a list may contain fewer than the requested limit.
The reader is for owner-only reads, not shared/admin access, writes, global
ORM scopes, authorization of loaded relations or automatic tenant isolation.
Other direct ORM/builder calls are unchanged and still need authorization.

Limits: at most eight filters, 1–100 returned candidates per call, filter
strings at most 1024 bytes, scalar/null values only and finite floats.
Application validation must enforce actual field types and business rules,
including field-specific string lengths and numeric ranges. This is not a
general query complexity limit or a pagination API.

### Mass assignment protection

```php
$writable = new \Careminate\Database\Security\WritableAttributes(
    ['title']
);
$writable->apply($record, $validatedInput);
```

The endpoint-specific allowlist rejects any unexpected field rather than
silently discarding it; checks the complete input before fill(); and only
forwards scalar/null values into the original fillable mechanism. It does
not bypass Model::fill or use setAttribute on incoming fields.

Authorize the target first, validate input, then persist via the existing
ModelManager. Use setAttribute for trusted server-owned values only. Do not
put passwords, role flags, owner IDs, tenant IDs or activation state into
general-purpose allowlists. Password/email/privilege changes need dedicated
authorized workflows; this milestone does not create them. If a model cast
throws during fill, discard/reload the partially mutated model; validation of
the input array is not an atomic ORM mutation guarantee.

### Public response projection

```php
$projection = new \Careminate\Database\Security\PublicModelProjection(
    ['id', 'title']
);
$public = $projection->project($record);
```

Projection intersects the model's existing toArray representation with a
trusted output allowlist and permits only scalar/null output. Unknown/hidden
fields absent from toArray are not fetched by getAttribute; nested structures
are rejected if explicitly selected. This does not guarantee that an existing
toArray implementation itself is safe; it must correctly honor hidden fields.
Do not include secrets in public output allowlists. Use explicit separate
serializers for authorized relationships.

### Optional AccountReadService

The included app service reads only the authenticated account, using the
account's id as its owner column and projecting only id and email:

```php
$service = $container->make(\App\Services\AccountReadService::class);
$account = $service->findForIdentity($identity, $requestedId);
```

Use only after authentication and account eligibility resolution. Return
generic 404 for absent/non-owned records and avoid exposing other account
metadata. No route is automatically registered.

### Transaction integrity and safe diagnostics

Use the existing ConnectionInterface::transaction() callback and make sure all
participating model operations use the same connection. Allow exceptions to
propagate through the transaction boundary; do not swallow failures inside
the callback. Do not publish external side effects before the database commit.
Do not put transaction-unsafe DDL inside business transactions; check actual
driver behavior. Existing rollback behavior is exercised in the new suite,
including querying after rollback and checking isFailed().

The new DatabaseFailureCategory enum provides fixed diagnostic categories
(connection, constraint, transaction, other, unknown) based on validated
SQLSTATE classification of a PDOException, including a bounded previous
exception search. It does not forward DSNs, SQL, binding values, driver
messages or stack traces.

```php
catch (\Throwable $failure) {
    $category = \Careminate\Database\Security\DatabaseFailureCategory::classify(
        $failure
    );
    $logger->error('Database operation failed.', [
        'category' => $category->value,
    ]);
    // At the outer application boundary return a generic 500 response.
}
```

This is an opt-in safe diagnostic after transaction cleanup, not a global
logging interceptor or an instruction to swallow exceptions. Do not pass
the original Throwable or request context to a public response or general
logging sink. Preserve appropriate existing domain error mappings outside
the transaction. Configure production error display off, debug disabled and
zend.exception_ignore_args on, and review query logs, exception handlers,
configuration dumps, slow-query logging and other diagnostic sinks. A category
is informational only; it does not determine retry safety or an HTTP status.
Use restricted database credentials, no administrative account for ordinary
runtime, and separate migration privileges. Existing secret configuration,
query logging and exception internals are not automatically sanitized.

### Framework verification

```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Database/Security
composer style:fix
composer check
composer audit
```

### Application verification

```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php tests/Smoke/database-security.php
php tests/Smoke/authentication.php
php tests/Smoke/auth-session-hardening.php
php tests/Smoke/crypto-cookie-hardening.php
php tests/Smoke/private-upload-hardening.php
```

The new smoke uses the existing 035 accounts migration in a separate in-memory
SQLite database. If its filename differs, adjust the path. No application
database credentials or real account data are used. Requires pdo_sqlite.

The regression suite checks existing builder behavior with quoted and SQL-like
values, update values, IN lists, the existing ungrouped OR find restriction,
scope filtering, strict hydrated ownership, field validation, hidden
serialization and rollback. It does not inspect generated SQL or prove every
existing driver binds parameters correctly. Run actual MySQL integration and
transaction tests in an isolated database and inspect core driver/ORM sources
before claiming production SQL security. MySQL production support must not be
inferred from SQLite tests.

### Validation status

Archive structure, file headers, fixture/test inventory and ZIP CRCs checked.
PHP and Composer are unavailable in the generator environment; PHP syntax,
PHPStan, PHPUnit, smoke tests and CI have not been executed.

References:
- https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html
- https://www.php.net/manual/en/pdo.prepare.php
- https://cheatsheetseries.owasp.org/cheatsheets/Mass_Assignment_Cheat_Sheet.html
