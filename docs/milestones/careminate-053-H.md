# Careminate 053-H — Configuration, Deployment and Operational Security Hardening

Incremental overlay for milestones 052 and 053-A through 053-G. Existing console command names, maintenance mode, report contract, health checks, routing and bootstrap service interfaces are retained. The original 052 PlatformCheck (including PHP >= 8.5.12) is intentionally unchanged. This overlay uses the 053-C EncryptionKey and KeyRing validation.

## 1. Apply the overlay

Commit or back up your framework and application first. Review source/config diffs.

- Copy framework/src and framework/tests into the framework repository.
- Copy application/config/deployment.php and application/tests/Smoke/deployment-hardening.php into the application repository.
- Keep the existing DeploymentServiceProvider registration, plus SessionServiceProvider and EncryptionServiceProvider. Do not register deploy:check a second time. Existing DeployCheckCommand uses the enhanced manager automatically.
- After loading the environment and application configuration, before resolving deployment services, add to bootstrap/app.php:

```php
/** @var Closure(RepositoryInterface): array<string, mixed> $deployment */
$deployment = require $application->basePath().'/config/deployment.php';
$application->config()->set('deployment', $deployment($environment));
```

RepositoryInterface above is Careminate\Environment\Contract\RepositoryInterface. Retain your existing provider and configuration order. Set APP_URL to the canonical external HTTPS URL in production (e.g. https://caremi.example.invalid). It is trusted configuration, not a request Host header. A URL alone cannot prove TLS is active.

## 2. Boot-time debug guard

Immediately after loading the app configuration in bootstrap/app.php, before registering providers or resolving HTTP services, add:

```php
if (PHP_SAPI !== 'cli') {
    (new \Careminate\Deployment\ProductionGuard(
        $application->config()
    ))->enforce();
}
```

This is an explicit integration step, not automatic. The HTTP guard rejects unknown environment names, missing/non-boolean debug and debug enabled in staging or production. Allowed environments: local, development, testing, staging, production. Adapt deliberately if using different names. Local/testing debug remains available. In production guard failures must return a generic error response; the web server must suppress PHP diagnostics even before bootstrap runs. If your existing front controller catches bootstrap exceptions, do not expose their messages or traces. The CLI branch above deliberately preserves deploy:check diagnostics; workers must remain in production with debug disabled and be started only after a successful preflight.

Configure APP_ENV and APP_DEBUG using your application's existing config/app.php mapping; verify that app.environment is exactly 'production' and app.debug is boolean false. Do not blindly change environment on your local workstation. This policy checks loaded values; it does not infer production from IP, domain, or request headers.

## 3. Production configuration and checks

The existing deploy:check reports:
- environment — exact production and boolean false debug.
- configuration — active and up to 16 previous keys validated using 053-C key-ring rules, including duplicate IDs/material.
- platform — unchanged 052 PHP version/extensions policy.
- storage — existing 052 directory accessibility.
- php-runtime — display_errors, display_startup_errors and expose_php off; log_errors and zend.exception_ignore_args on. Missing/unknown flags fail closed.
- https-configuration — trusted HTTPS APP_URL, no userinfo/query/fragment.
- session-cookie — resolved SessionOptions secure flag.
- public-directory — public/index.php plus bounded read-only tree scan, denies symbolic links, additional PHP files, common sensitive/backup extensions, private source/storage directories, hidden files (except .htaccess and .well-known directory), and group/world-writable public entries on POSIX.
- private-permissions — named writable private storage paths and local .env* files (except .env.example and .env.dist templates) checked on POSIX. All private directories must not be public descendants or ancestors; other-user permission bits must be zero. Secret files must deny group write/execute and all other-user access; owner execute is also denied. Safe common modes: 0700/0750/0770 for directories and 0600/0640 for secrets (trusted group only).

Required directories: storage, storage/deployment, storage/logs, storage/rate-limits, storage/scheduling, storage/cache, and optionally the configured uploads.root. Provision these on the production host under the intended service identity. Cache subdirectories and files, worker/session directories, external log locations, database files and any external secrets require independent permission/ownership review. Do not apply recursive chmod or chown blindly to live storage. Use a restrictive umask such as 0027 for production processes. Preserve existing keys and state; no key regeneration or permission mutation is performed here.

Windows ACLs cannot be evaluated by PHP POSIX mode bits: private-permissions deliberately reports fail on Windows. Use the supplied cross-platform smoke test on XAMPP. A Windows production deployment needs a separately reviewed ACL-aware check; do not treat partial readiness as success.

The checks are read-only and run as the CLI identity. Neither the public scan nor the permission checks prove server configuration, other identities' access, symlink race safety, ownership or ACLs, recursive storage privacy, all possible sensitive file types, or deployment readiness in isolation. The scanner has a deliberate 10,000-entry and 32-level ceiling. Use a reviewed immutable public tree; never put user uploads, code caches, logs, databases or backups into public/. Do not use a public storage symlink. Directory/file extension filtering is defense in depth, not authorization.

## 4. Web server and PHP setup

The deployment directory includes illustrative examples for Apache, Nginx and PHP production settings. Merge with your existing TLS configuration; adjust roots, PHP handler, socket, service account, and static asset policy. Do not install both server snippets, and do not replace php.ini. For XAMPP local development the examples are reference only. Make sure the actual DocumentRoot is caremi/public, not the whole app directory, and only the root front controller is executed. Avoid serving a PHP source file as static text. Keep public/ read-only to the web worker, except no writable runtime paths should appear there. Configure request limits and proxy trust at the actual trusted server; no forwarded-header-based scheme inference is introduced.

Validate configuration before reloading: apachectl configtest or nginx -t on the matching production server. Separately inspect the effective PHP settings for web/FPM and worker/CLI, since CLI deploy:check sees only CLI settings. Route diagnostics to protected storage and redact sensitive logs. For staging, use synthetic data, test TLS and redirects, error responses without traces, session Secure/HttpOnly/SameSite flags, security headers from 053-A and public-root access restrictions. Verify requests for known non-sensitive fixture paths representing .env, config, storage and extra PHP files are denied/not served. Do not add real secrets to public for testing. Do not enable HSTS until HTTPS is verified and rollback is understood.

References: https://www.php.net/manual/en/language.error-handling.diagnostic.php and https://httpd.apache.org/docs/2.4/en/mod/core.html.

## 5. Local validation in Git Bash

Framework:
```bash
cd /c/xampp/htdocs/caremi/framework
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Deployment
composer style:fix
composer check
composer audit
```

Application:
```bash
cd /c/xampp/htdocs/caremi
composer dump-autoload
php tests/Smoke/deployment.php
php tests/Smoke/deployment-hardening.php
php careminate deploy:check
```

The new smoke must pass locally. deploy:check is a production gate and is expected to exit 1 on ordinary development and Windows environments. A failed preflight is not an application test failure. Do not suppress it.

## 6. Production acceptance

On a reviewed release, use committed composer.lock and dependency constraints with composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction; composer check-platform-reqs --no-dev; composer audit --no-dev. Run deploy:check (all pass / exit 0), then health:check with reviewed required checks. Verify web/FPM settings and permissions as the actual service identity. Verify migrations/backups/restore, queue workers, scheduler, rate limit store and app-specific smoke tests on staging before moving traffic. Coordinate maintenance and worker restarts with deployment operators. No action is taken automatically by this package. Do not expose deployment reports publicly.

## Status

Prepared against prior milestone archives, not a full current framework/app checkout. PHP and Composer were unavailable in the build environment; runtime lint, PHPUnit, PHPStan, actual server config tests and CI are pending. ZIP and static file checks are not a security certification.
