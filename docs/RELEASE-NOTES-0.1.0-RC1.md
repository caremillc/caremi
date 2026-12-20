# Careminate Framework 0.1.0-RC1 — draft release notes

Status: unpublished candidate proposal, not a stable release.

## Framework scope
- Container, configuration, environment, application foundations and service providers.
- HTTP, routing, controller, middleware, exceptions, console and logging.
- Filesystem, database connections, transactions, migrations, schema, query builder, ORM, relationships, collections and pagination.
- Validation, authentication, authorization, sessions, CSRF, rate limits, cache, cookies and encryption.
- Views, events, queue, mail, notifications, scheduling, localization, health, testing and deployment.
- Consolidated 053-A through 053-I security hardening overlays.

These labels reflect earlier milestone history; this tooling package does not contain the complete framework source or assert each feature is accepted. Check the actual Git repository and its full test suite.

## Candidate-specific additions
- API freeze inventory and reflection-based signature comparison.
- Package metadata, Composer and installed-version verification.
- Windows/Linux PHP 8.4 and 8.5 verification workflow.
- Read-only release tree check and local candidate archive builder.
- Upgrade guidance and acceptance record.

## Known compatibility and release constraints
- PHP library target ^8.4; the existing 052 deployment readiness check retains PHP >= 8.5.12 and may fail on Windows by design due to POSIX permission policy.
- Prior hardening changed Basic middleware constructor, browser login flow, cache data format, sender policy, queue limits, allowed channels and environment settings; see UPGRADE-053-TO-054.md.
- Package is still 0.x and pre-release; the explicit reviewed API freeze is a project policy, not a guarantee of stable 1.0 API.
- No full-repo runtime tests or dependency audit were available to the package generator. Draft release notes require maintainer review and CI evidence.
