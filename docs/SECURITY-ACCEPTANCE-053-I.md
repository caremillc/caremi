# Security acceptance record — 053-I

Status at package creation: source consolidation and package integrity checks only. All runtime, integration, CI, server and operational items remain pending. Record date, reviewed commit of each repository, PHP version, Composer version, OS, dependency lock hash, tester, test evidence and outcome for each target. Do not store actual keys, credentials, session tokens, request bodies or customer data in evidence. Use synthetic test accounts. No ASVS certification or production authorization is implied.

| Area | Required local evidence | Additional staging / release evidence |
|---|---|---|
| HTTP | HTTP and pipeline tests: framing, bounds, response headers, generic errors | Raw HTTP limits at actual proxy/server, TLS, security headers, trusted forwarding, route compatibility |
| Authentication | Invalid credentials, rate limits, active identity resolution | Canonical identity uniqueness, concurrent throttle store, credential abuse resistance |
| Authorization and sessions | Denial, rotation, logout and CSRF tests | Real browser cookie flags, expiry, old ID rejection, object/tenant authorization on every API and route |
| Crypto | Tamper/context/key rotation/cookie tests, key-ring check | Key generation and controlled rotation, secret storage, recovery/rotation procedure, absence of sensitive logs |
| Uploads | Private storage, type/size, owner gate and integrity tests | Verify actual multipart limits, malware/content policy, authorized download, private directory ownership and ACLs |
| Database | SQLite ORM, bindings, field maps, scopes, projections, rollback | MySQL integration in isolated DB, all raw SQL review, authorization checks, DB least privilege, backup restore |
| Background | JSON cache/queue limits, registered jobs, lock tests | Cache format cutover, multi-process reservation/retry, job idempotency, deadlines, private lock/store paths |
| Communications | Queue/sender/channel quotas, resolver and header tests | Trusted TLS SMTP, certificate verification, consent and channel policies, provider quotas, no secret/message logs |
| Deployment | Production guard, key ring, runtime, HTTPS and mode policy smoke | All deploy:check statuses pass under appropriate identity, effective web PHP settings, public root/ACLs, health checks |
| Dependencies | Installed composer audit in both repositories; app lock audit | Review advisories, abandoned packages, transitive dependencies and platform compatibility; validate locked deployment |
| CI | Whole PHPUnit suite, PHPStan, style/lint on supported PHP/platforms | Linux symlink/concurrency tests, actual supported PHP versions and production staging |
| Release | Both git diffs reviewed; all acceptance reports retained | Rollback and restore exercised, old workers stopped, maintenance/health gates, formal owner sign-off |

## Gates

1. **Package gate:** integrity manifest verified, all files reviewed, local changes merged.
2. **Local gate:** full framework suite and every security smoke exit 0. A skipped platform-specific test must be recorded and executed on a platform that supports it. No unexplained static-analysis suppressions.
3. **CI gate:** same tests on real supported PHP versions and Windows/Linux as applicable. Dependency audit findings reviewed and remediated or explicitly risk-accepted by authorized maintainers; unreachable advisory service is not evidence of a clean audit.
4. **Staging gate:** deploy:check exit 0 on production-like POSIX host; health:check required checks healthy; verify actual HTTP, independent service identity, actual DB, SMTP and workers without real customer data. Windows POSIX permission result is deliberately fail-closed.
5. **Release gate:** review changes, migration/backups/rollback, resolve open security defects and document sign-off. Do not treat an archive, successful local smoke or automated dependency audit as a full security assessment.

Use OWASP ASVS 5.0 as a broader verification reference (https://asvs.owasp.org/). These are project-specific gates, not a complete ASVS coverage matrix. Composer audit detects known dependency policy issues, not framework business-logic defects (https://getcomposer.org/doc/03-cli.md#audit).
