# Careminate Starter

A deliberately independent demonstration using Foundation Application, Environment Loader,
ResponseFactory, HealthManager, ProductionGuard and PSR-15 middleware. No database,
sessions, authentication, email, queue or scheduler is configured. Readiness tests
only PHP JSON support and readable/writable local storage. It is not a production
deployment template. The private project's license is deliberately marked proprietary
until the owner approves a distribution license; the framework remains MIT.

## Setup
For a local checkout see the package root README. For a stable install use a fresh
copy and configure the verified VCS remote if not registered. Then:

```bash
cp .env.example .env
composer validate --strict
composer install
composer check-platform-reqs
composer audit
composer smoke
php -S 127.0.0.1:8080 -t public public/index.php
```

The exact stable requirement cannot resolve before 0.1.0 is available from the
configured package source. Commit the generated lock for the actual application
after reviewing it. Use the development server only on loopback.

From a second terminal:

```bash
curl -i http://127.0.0.1:8080/
curl -i http://127.0.0.1:8080/health/live
curl -i http://127.0.0.1:8080/health/ready
curl -I http://127.0.0.1:8080/health/live
curl -i http://127.0.0.1:8080/missing
curl -i -X POST http://127.0.0.1:8080/
```

Expected statuses: 200, 200, 200, 200 (no body), 404, 405 (Allow: GET, HEAD).
All handler responses carry Cache-Control: no-store and security headers.
The smoke script tests the handler rather than actual network/HEAD emission.

For actual application integration use the existing application's route registration,
HTTP kernel, service providers and exception handling, not this fixed-route handler.
Configure real health checks only when services exist. Use 053-H and 055 deployment
runbooks before exposing an application publicly.
