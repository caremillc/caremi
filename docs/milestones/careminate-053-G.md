# Milestone 053-G — Mail, Notification and External Communication Security Hardening

Incremental framework/application overlay for PHP 8.4+, following 039, 045–047 and 053-F. Contains complete files, not fragments. Back up or commit the existing repositories and review the diff before applying. No live mail is sent by the supplied tests.

## Install
- Copy `framework/src/` into the framework's `src/`, and `framework/tests/` into its `tests/`.
- Copy `application/config/notifications.php` and `application/tests/Smoke/communication-hardening.php` into the app's corresponding locations. Do not overwrite other configuration.
- Keep existing Mail, Notification, Queue, RateLimiting, Config, Log and database providers. Ensure RateLimitingServiceProvider is registered before resolving MailManager or NotificationManager.
- Keep queue job mappings `mail.send` to `Careminate\Mail\Queue\SendMailJob::class` and `notification.send` to `Careminate\Notification\Queue\SendNotificationJob::class`. Keep the application RecipientResolverInterface binding; it must resolve authorized current recipients (not accept arbitrary addresses from request data).
- In bootstrap/app.php after environment/config loading and before resolving notification services, add:
  ```php
  $application->config()->set(
      'notifications',
      require $application->basePath().'/config/notifications.php'
  );
  ```
  The config defaults to the existing built-in channels. Remove channels that should be unavailable; an empty list disables all built-in notification delivery. For application-defined channels, explicitly configure a custom NotificationManager with a trusted allowlist and limiter. The stock provider accepts only its built-in channels.
- Ensure that storage/rate-limits is private, writable by web/worker processes, and shared by those processes. Multiple servers require a shared atomic RateLimitStoreInterface implementation; an in-memory store is only for tests. Do not expose this directory from the web root.
- Set MAIL_MAILER=log or array for development. For SMTP, use a trusted configured host, implicit TLS port (normally 465), and the matching username/password pair; unauthenticated SMTP is supported when both are empty. Never source SMTP settings from client input, or disable certificate verification. Protect credentials outside version control. Use maintained Symfony Mailer releases, at minimum 7.4.24 or 8.1.12 on the respective branches, and run composer audit; this archive does not replace composer.json or lock files. Review dependency constraints before updating.

## Security behavior
- Existing ASCII header validation extended to Unicode control and line/paragraph separator characters for display name and subject; duplicates rejected case-insensitively across a message. This is a deliberately conservative policy; SMTP local parts can technically be case-sensitive.
- Attachment limits: 5 MiB per file, 10 MiB total, max five files. Safe attachment names reject path separators, trailing dots and reserved device names. fromDirectory selects a single file in a trusted directory, not arbitrary paths. fromFile remains available for trusted paths; streams and direct symlinks rejected. These checks do not make attacker-writable directories race-safe; authorize the file, keep directory ownership trusted and scan untrusted uploads before attaching. No content/MIME scanning is provided.
- Provider-managed Mailer accepts only the exact configured from address AND name. Always use MailManager::builder() or the configured Address. Old queued messages with a different sender must be reviewed before deployment. Direct manually-created Mailer instances retain backward compatibility, but must explicitly receive a throttle and sender to be protected.
- DeliveryThrottle uses 100 attempts per 60 seconds globally per scope, and 10 attempts per recipient per 60 seconds. Mail counts each intended recipient before delivering the entire message; notifications count each channel attempt across all channels. Mail-backed notifications consume both independent quotas. Failed deliveries, denied recipient attempts and failed multi-recipient preflights may consume quota; no rollback is attempted. Limiter errors fail closed. This is not a distributed exactly-once delivery guarantee.
- Queue payload keys are validated exactly; mail attachments are not queueable and mail dispatch applies the 053-F JSON size limit before dispatch. Job identifiers/payload shapes are unchanged for existing well-formed jobs. Queue storage remains a trusted write boundary; strict validation does NOT authenticate a malicious writer. Restrict queue/database access, encrypt sensitive storage where appropriate, never dispatch jobs directly from untrusted input, enforce permission/consent at application boundaries. Delivery failure can trigger existing worker retries; inspect retry policy and dead-letter retention.
- Notifications resolve the current recipient in the worker, rather than trusting a queued email address. Disabled/unregistered channels are rejected before delivery. Dispatcher maintains per-channel failure isolation; queue job errors remain generic where transport/channel wrappers are used.
- SMTP uses implicit TLS and retains default Symfony peer verification. SMTP exceptions are replaced by generic errors without exception chaining. No raw message, recipient, credentials or payload should be logged; the original LogTransport logs only counts. ArrayTransport/ArrayChannel retain messages in memory for diagnostics/tests only. Avoid dumping messages, configuration and queue payloads; sensitive parameter attributes are defense in depth, not complete secret redaction.

## Validate in Git Bash
From /c/xampp/htdocs/caremi/framework:
```bash
composer dump-autoload
php vendor/bin/phpunit tests/Unit/Mail
php vendor/bin/phpunit tests/Unit/Notification
php vendor/bin/phpunit tests/Unit/Security/Communication
composer style:fix
composer check
composer audit
```
From /c/xampp/htdocs/caremi:
```bash
composer dump-autoload
php tests/Smoke/mail.php
php tests/Smoke/notifications.php
php tests/Smoke/communication-hardening.php
```
Expected last line: Communication hardening smoke test passed.
These tests exercise local array transports and deterministic rate-limit stores, not SMTP or a production database. Verify configured provider resolution, shared-store behavior, existing queue processing and actual TLS connectivity in a staging deployment with synthetic data before production.

## Acceptance status
Assembled against prior milestone archives, not a full current repository checkout. PHP and Composer were unavailable in the packaging environment. Run the above commands and CI before accepting; do not treat packaging checks as runtime or security certification.
