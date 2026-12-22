# Careminate integration review through Milestone 056
Audit date: 2026-12-20. Input: user-supplied caremi.zip. This is a recovery package,
not a new roadmap milestone, complete runtime certification or published release.

## Scope and coverage

- Source inventory before remediation: 485 PHP source files and 179 PHP files
  under framework/tests (including fixtures), 32 framework source module directories.
- Compared latest available milestone artifacts 031-R, 034–048, 049-complete,
  050–052, 053-A–I, 054–056. For overlapping paths, later milestone wins.
  445 reference paths: 269 byte-identical ignoring CRLF/LF, 174 different,
  2 absent at the expected paths. All 59 explicitly listed public interfaces and
  27 public classes in the release API policy have corresponding path entries.
- All 21 reference documentation and deployment-template paths from 054–056 are also present and identical ignoring line endings.
- Original independent milestone packages 001–030 and 032–033 were not found in
  the available saved ZIP inventory; the uploaded source is authoritative for those
  areas. Their exact original specifications and every historical inline correction
  cannot be independently reconstructed. No claim of full historical equivalence.
- All 049-complete reference paths are present. The 031-R collection/paginator and
  032 lifecycle source/test families are present; don't overwrite local ORM work
  with earlier milestone variants.
- Inventory differences are not automatically issues; many are local formatting,
  refactoring or necessary later fixes. The repair only changes paths listed in
  CHANGED-FILES.tsv. It does not change ORM/database schemas, migrations, existing
  routes' names/paths, public framework interfaces or application domain models.
- The uploaded archive includes an actual .env, Git history, vendor directories
  and storage contents. The recovery archive excludes these, uses .env.example
  only, and does not disclose the real configuration. Keep future source archives
  free of secrets, Git metadata, generated caches and real customer/database files.
  Rotate credentials if they were exposed to an unauthorized party.

## Confirmed defects and repairs

| Severity | Source evidence in uploaded files | Improvement |
| --- | --- | --- |
| Blocker | bootstrap/app.php calls ProductionGuard before environment/app config is populated; guard requires valid typed environment/debug. | Load env and app configuration first, then enforce guard for HTTP and CLI. |
| Blocker | bootstrap/app.php uses $this->container() and $this->application() at top level in health registration. | Use existing $container and $basePath, keep optional reports-storage check. |
| High | public/index.php var_dump after kernel run; bootstrap exceptions occur before kernel's error handler. | Remove diagnostics, catch bootstrap/emission failures with generic 500 and suppress HEAD body; do not disclose raw exception. |
| High | routes/web.php imports App\Http\Controllers\DownloadController (actual class is nested Download\DownloadController); InfrastructureHealthController is unresolved. | Correct the import and alias framework HealthController. Preserve existing route paths and names. |
| High | Mail and localization config loaded after provider registration, localization provider reads its settings immediately; eager dispatch before boot and upload resolution during bootstrap. | Load mail/localization/notification settings before provider registration; remove unintended event dispatch and eager private storage resolution. |
| High | RequestSizePolicy is registered, but RequestSizeMiddleware never attached; API throttle binding not referenced by routes; SecurityHeadersMiddleware inside exception/maintenance handling. | Apply raw-body size middleware to current JSON/demo API and POST /users, use existing 60/min throttle on API routes, and wrap error/maintenance responses in security headers. No multipart upload route enabled. |
| High | config/uploads.php uses CWD-relative directory; example points at storage/uploads absent in uploaded storage tree; runtime provider does not reject a public-directory overlap. | Anchor relative paths to app base, default/example storage/private, reject ambiguous drive-relative paths and canonical public overlap at resolution. Existing real .env left unchanged. |
| High | framework/tests/Unit/Notification/NotificationTest.php declares NotificationHardeningTest; original NotificationTest and MailTest functional coverage lost. | Place hardening class at its proper PSR-4 path, recreate functional NotificationTest and MailTest with actual current interfaces. |
| High | framework and application Composer require ^8.5.12; RC workflow has PHP 8.4/8.5, starter requires ^8.4, PHPStan fixed at 80512; app lacks PHPUnit dependency despite feature-test runner. | Restore ^8.4 library/app roadmap, set framework dependency resolution platform to 8.4.1 (uploaded PHPUnit 13.5.4 and several Symfony lock entries need >=8.4.1), analyze 8.4, include ext-fileinfo/ctype, add app PHPUnit and SQLite dev prerequisites, both CI workflows cover both PHP minors. Maintain 8.5.12 production PlatformCheck separately. Lock files are not fabricated: regenerate/review locally. |
| Medium | ExceptionHandler Accept matching uses 'application/', 'text/', '/*' not actual media ranges; quality regexp accepts arbitrary separator. | Correct wildcards and decimal point, add regression tests and correct former test wildcard. |
| Medium | ValidationServiceProvider not registered in main bootstrap. | Register existing provider after ORM; no changes to validation contracts. |
| Medium | Application feature health test uses actual maintenance marker; existing XML doesn't isolate DB/private-root settings. | Use isolated maintenance marker in feature test and safe test env settings. New bootstrap-recovery smoke tests actual kernel routes and deliberately unavailable DB readiness. |

## Acceptance blockers not silently repaired

1. Missing framework/release/api-baseline.json. The release tool explicitly throws
   without it. Capture against the actual installed code and review the resulting
   signature diff before committing it. A fabricated reflection baseline defeats
   the gate and is not supplied.
2. The uploaded archive exposes v0.0.56 tag ref paths but no loose
   v0.1.0-RC1 or v0.1.0 tag refs; inspect actual Git refs with git tag --list
   (packed refs may exist). The stable builder requires annotated RC1 and stable
   tags, ancestry, clean tree, exact commits and actual approval. No tags created,
   deleted, moved, pushed or published by this audit.
3. Existing locks describe the old PHP requirement and lack newly declared app QA
   packages. Refresh in the development checkout, inspect package/API differences,
   then commit reviewed lockfiles. The old PHP 8.5.12 setting may have been a
   deliberate local choice. The proposed remediation restores the original 8.4
   roadmap, not the production PHP threshold; if 8.4 truly cannot pass, report the
   incompatibility and request owner approval before changing the roadmap.
4. Several earlier sources are not PSR-12 formatted (compact one-line methods,
   unorganized imports). Run the existing formatter and review the actual diff,
   then PHPStan level 10 and unit suite. Do not mask errors or weaken QA.
5. Auth/session/CSRF/authorization and private upload infrastructure exist; actual
   web business routes remain examples, not real authorized resource endpoints.
   PreferenceController is not exposed by the current route table. Do not treat
   example /users mutation routes as real authenticated CRUD. Before production
   application use, add actual account/session/authorization/CSRF policy to routes
   that mutate real data, verify ownership and separate multipart enforcement.
   Not a reason to invent a new application feature milestone.
6. Deployment 055 and 053-I require real staged MySQL restore/migration rehearsal,
   actual HTTPS, worker/scheduler and permission checks. Windows mode-bit
   limitations deliberately fail closed for production. No certification on XAMPP.
7. Stable starter exact 0.1.0 needs a verified VCS/registry tag; local path
   installation is not proof of release distribution. Keep starter separate.
8. External CI action ref validity, network dependency audits, PHP behavior and
   full security of all source paths not independently certified.

## Executed validation

- 22 operational helper Python unit tests: PASS (mock/synthetic DB clients and HTTP responses).
- 445 reference paths reconciled; 2 absent expected test paths restored.
- After remediation: 704 unique declared path-matched source/test/app/starter
  symbols in a static declaration scan; no mismatched namespace/file names or
  unresolved explicit Careminate/App imports found by that scan. Not a PHP parser.
- The recovery diff was applied and reversed in an isolated synthetic checkout and exactly reconstructs all 20 changed files.
- JSON manifests, PHPUnit XML configuration, CI workflow YAML syntax and Bash
  syntax parsed successfully. These checks do not establish Composer or CI semantics.
- PHP CLI and Composer not installed in the audit environment. PHP lint, PHPStan,
  style fixer, PHPUnit, actual bootstrap and application smoke commands were not
  executed here. Proposed changes must pass the local gates below before 057.

Conclusion: milestone 056 not accepted. Apply recovery, run gates, then continue
the unchanged roadmap to 057 — Framework Developer Tools and Code Generation.
