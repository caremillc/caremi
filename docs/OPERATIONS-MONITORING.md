# Queue, scheduler and monitoring operations

## Supervision examples

Four Linux systemd templates are provided. They use the existing queue:work (maximum 100 jobs per batch) and schedule:run (existing scheduled tasks) without changing console contracts. Both are Type=oneshot, use a dedicated careminate service account, explicit working directory, restrictive umask and read-only code filesystem with named writable storage. No endless shell loop or root PHP execution. Adjust user/group, actual root and PHP binary, private storage paths (including separately approved external uploads if needed), log retention and DB access. Keep keys and config outside web root; do not add broad write permissions. Isolate staging from live integrations. Service account must have appropriate actual permissions.

Queue timer calls the batch after inactivity (illustrative 5 seconds), without overlapping the same service instance. The scheduler timer runs at minute boundaries; if a previous activation is active it will not create a parallel invocation, and it does not replay missed runs. Existing FileLock is local/trusted single-host protection, not a distributed scheduler. Do not enable a second cron/task scheduler that runs the same tasks. Select a single scheduler owner or design a distributed lock. systemd unit scope does not coordinate other worker processes or servers.

Queue batch execution timeout 120s plus 15s stop grace, scheduler 45s plus 10s stop grace. Prior 045 default per-job reservation lease 300s. Review shorter custom leases, maximum task/job duration and backoff. Every active job must have a lease longer than enforced max execution/termination plus margin; batch time limit can interrupt halfway and duplicate delivery may occur after lease expiry. Only supervise idempotent retry-safe tasks. Do not assume graceful cancellation or exactly-once delivery. Review resource limits, external network timeouts and retry policies.

On a Linux **staging** host, copy reviewed unit files to /etc/systemd/system using authorized admin procedures. Check actual installed php path, account and root; then:
```bash
sudo systemd-analyze verify /etc/systemd/system/careminate-{queue,scheduler}.{service,timer}
sudo systemctl daemon-reload
# Enable only after staging readiness, no unintended external destinations and lease review:
sudo systemctl enable --now careminate-queue.timer careminate-scheduler.timer
systemctl list-timers --all | grep careminate
systemctl status careminate-queue.service careminate-scheduler.service
```
Stop timers before maintenance/deployment and ensure active services have drained or use reviewed termination procedure; stopping a timer does not stop its active service. Do not overwrite production units with these examples. XAMPP Windows developers can run one synthetic CLI invocation manually; Windows Task Scheduler requires separate non-overlap and runtime-limit configuration and is not supplied here.

## Monitoring and alert review (sample starting thresholds)

| Signal | Source | Initial trigger |
|---|---|---|
| HTTPS liveness | /health/live | repeated non-200 or non-alive status |
| HTTPS readiness | /health/ready | non-healthy (including 200 degraded), except approved maintenance |
| HTTP latency | bounded staging sample | p95 exceeds reviewed threshold; default example 1500ms |
| Queue backlog | read-only aggregate DB counts or Health QueueCheck | >1000 ready jobs (existing 050 default example) |
| Failed jobs | aggregate DB counts | >0 (investigate promptly; no automatic retry/delete) |
| Scheduler | service outcome and app.heartbeat log | heartbeat absent for >3 expected intervals outside maintenance |
| Storage | host metrics | free space below site-defined reserve; alert before backup or DB growth exhausts disk |
| Backup | protected backup manifest/restore drill | missed approved backup window or failed restore verification |
| Security | fixed security events, worker failures, anomaly rates | review abnormal patterns; avoid PII and raw exceptions |

The original HealthServiceProvider registers cache and queue checks as optional; review which dependencies must be critical in *your* staging/production health policy. A degraded health result may return HTTP 200 and CLI exit 0, which the 055 readiness gate explicitly rejects. No alerting service, log collection or permanent monitor is installed by this overlay.

In a private operator terminal:
```bash
journalctl -u careminate-queue.service --since '-15 min'
journalctl -u careminate-scheduler.service --since '-15 min'
php careminate health:check
php careminate queue:failed
```
Existing queue worker can return success even when a handler fails and is released/retried, so monitor actual queue failure/backlog metrics, not only process exit. Queue failed details are operator-only. Never publish job IDs, recipient/message content, credentials, authorization headers, cookies, SQL values or traces. Protect system logs and rotation; adapt safe telemetry from 053-C and 053-F. Use actual shared store monitoring for multiple web/worker instances, test reservation contention and lease expiry with synthetic jobs.

Aggregate queries for the inspected 045 schema (MySQL/MariaDB; use a read-only monitoring connection with reviewed grants):
```sql
SELECT COUNT(*) AS ready_jobs
FROM careminate_jobs
WHERE failed_at IS NULL
  AND available_at <= UNIX_TIMESTAMP()
  AND reserved_until <= UNIX_TIMESTAMP()
  AND attempts < max_attempts;

SELECT COUNT(*) AS failed_or_exhausted
FROM careminate_jobs
WHERE failed_at IS NOT NULL
   OR (attempts >= max_attempts AND reserved_until <= UNIX_TIMESTAMP());
```
These return counts only; adapt if your migration schema differs. Monitor query cost/indexes and clock synchronization. Do not issue queue retry or cleanup automatically.

References: https://www.freedesktop.org/software/systemd/man/latest/systemd.timer.html and https://www.freedesktop.org/software/systemd/man/latest/systemd.service.html.
