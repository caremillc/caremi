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
