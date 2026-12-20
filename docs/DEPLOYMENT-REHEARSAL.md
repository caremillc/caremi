# Deployment rehearsal — 055

Operate only on a disposable, production-like staging application with synthetic data and separately authorized maintenance/rollback window. Confirm exact framework commit, app commit, committed app lock, RC from 054, database identity, host, known configuration, synthetic credentials, no production mail/queue/webhook destinations. Prior 053-H deployment readiness requires actual production settings (APP_ENV mapped to production, boolean debug false, secure PHP defaults, PHP >= 8.5.12, POSIX private permissions); ordinary Windows local/XAMPP preflight deliberately fails. Stage on Linux where possible and preserve existing middleware/command mappings.

## Sequence

1. Confirm framework 054 verification and CI matrix; application 054 verification and all 053-I tests. Review existing dependency audit results. Provision stage directory permissions, key ring, logs and rate-limit/cache/scheduler stores. Configure HTTPS trusted host, public document root and secret storage. Use protected staging-only shell.
2. Prepare reviewed rollback artifacts: prior framework/app commits and lock files, keys, app settings, database and private files. Review pending migration list and ordering. Run `php careminate list` and use the actual migration commands/options listed by your existing version; do not guess destructive rollback or reset commands. Verify pending migrations on isolated synthetic data. If a rollback migration exists, review its effects first, test only in the scratch DB, and rehearse restoration where down migration could lose data. Record schema and migration repository state.
3. Baseline CLI and HTTP checks:
   ```bash
   bash tools/ops/verify-readiness.sh --staging-only
   python3 tools/ops/http_probe.py --base-url https://staging.example.invalid --staging-only
   ```
   The CLI verifier requires the existing deploy:check and overall healthy health:check result (not merely exit zero). It checks the actual app lock; health checks may perform existing diagnostic cache I/O/DB queries. The probe requires the actual 050 health/live and health/ready paths and 053-A security header integration. If your paths differ, review and update the probe deliberately. Do not disable TLS verification or expose diagnostic details. Record the observed response/status only.
4. Block staging traffic and stop timer(s) so no further work is scheduled. Wait for active batch/tasks to finish or use a reviewed cancellation/recovery policy. Confirm no alternate cron or workers still operate; ensure no other database writes/DDL. `php careminate down` enables the 052 marker, which blocks all HTTP including health routes, but **does not** stop CLI workers or DB traffic. Do not automate toggling maintenance on a shared instance. Verify:
   ```bash
   php careminate down
   python3 tools/ops/http_probe.py --base-url https://staging.example.invalid --mode maintenance --staging-only
   ```
   Expect both 503 / {"status":"maintenance"}, Retry-After and no-store. If any discrepancy occurs, leave staging isolated and investigate; do not blindly run up.
5. Perform the synthetic DB rehearsal (DATABASE-REHEARSAL.md), review migration backup/restore and recovery timing. Deploy the reviewed RC into the staging release path using the existing composer.lock, installed actual tag reference and platform checks. No composer update in production. If disposable staging is used for testing with dev dependencies, perform a separate production-like no-dev install gate.
6. Run reviewed pending migration(s) against the intended staging DB only. Check migration status, schema, transaction compatibility and application invariants. Verify cache format cutover from 053-F and app service container/route/queue registrations. Do not recreate encryption keys. Run CLI production readiness before opening traffic; health:check must report healthy, preflight all pass. While down, HTTP maintenance status is still expected.
7. After all gates pass and the operator approves reopening, run:
   ```bash
   php careminate up
   python3 tools/ops/http_probe.py --base-url https://staging.example.invalid --staging-only
   ```
   Verify response headers, actual TLS, authorized and denied application routes, secure cookies and sanitized errors. Restart reviewed staging workers/timers; verify synthetic job outcomes, schedule execution and monitoring. Keep actual external delivery disabled.
8. Optional bounded latency sample (only after explicit staging authorization):
   ```bash
   python3 tools/ops/http_probe.py --base-url https://staging.example.invalid --staging-only --count 20 --concurrency 4 --p95-limit-ms 1500
   ```
   That is 20 samples **per endpoint** (40 total) and at most four concurrent requests; no redirects/proxy inheritance and default system TLS trust. Each result must meet the specified nearest-rank p95 latency threshold and zero failures. 1500 ms is a draft operator-adjustable smoke target, not an SLA, capacity benchmark or proof of concurrency correctness. Timing includes client/TLS overhead and socket operation timeout is not a guaranteed overall request deadline. Separately test actual workload and database/queue concurrency in staging under an approved resource budget.
9. Rehearse rollback before approving release. Keep staging isolated/down on failure, stop/detach workers, restore the coherent prior release and reviewed lock, schema-compatible database snapshot and relevant private state; review destructive migration/downgrade risk. Clear only reconstructible caches; do not regress to unsafe object deserialization. Retain encryption keys and plan job idempotency/retry. Re-run CLI/HTTP and active work checks before reopening. Do not perform automatic rollback or production restoration using these scripts.

The package does not remotely connect to, deploy to, or certify any server. The earlier 054 release version remains a proposal until actual release owner acceptance.
