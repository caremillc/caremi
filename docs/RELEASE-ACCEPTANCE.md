# Release acceptance — draft 0.1.0-RC1

No box is pre-approved. Record framework SHA, application SHA, release tag, application lock SHA-256, tested PHP/Composer/OS, PHP extension list, date, reviewer, evidence, skipped tests and remaining limitations. Keep evidence free of credentials and customer data.

## Gates
- [ ] Reviewed complete 053-I installation, local fixes and security acceptance record.
- [ ] Composer package name/type/license/description/PSR-4 and dependency constraints verified; no unintended pinned root version or production dependency on dev packages.
- [ ] All known contracts resolve; additional contracts and intended public/protected extension points reviewed.
- [ ] First API snapshot captured from actual reviewed full checkout, reviewed and committed; compare previous actual release/tree if available. API snapshot check passes.
- [ ] Full framework PHPUnit, PHPStan, lint/style, strict optimized autoload and platform checks pass.
- [ ] PHP 8.4 and PHP 8.5 matrix passes on Ubuntu and Windows. Record dependency sets if library lock is untracked. Resolve or document platform-specific skips and run skipped capabilities on Linux.
- [ ] Installed dependency audit, application lock audit and supported production dependency set reviewed; do not ignore unreachable advisory services or unreviewed findings.
- [ ] Application test run uses actual local intended framework source; isolated RC app installs exact VCS version and expected commit (not path alias).
- [ ] All nine security smoke tests, existing non-security smoke and full application acceptance tests pass.
- [ ] Actual HTTP/HTTPS, authorization, MySQL, filesystem/ACL, SMTP, queue/scheduler and cache behavior verified using synthetic staging data.
- [ ] Secure PHP/FPM/worker settings, deploy:check/health:check, backup/restore, schema compatibility, cold start, cache cutover and rollback verified.
- [ ] Release notes and upgrade caveats reviewed; package contents and any public artifacts inspected for secrets and private material.
- [ ] Clean reviewed Git tree; candidate annotated tag points at reviewed commit; no mutable path repository override in RC staging lock.
- [ ] Artifact created from annotated tag, SHA-256 and commit checked, independently install-tested.
- [ ] Release owner approval and publishing destination established. Create a prerelease only after approval; no automatic publication.

## Sign-off template
Framework commit: __________
Application commit: __________
Candidate tag: __________
CI run IDs: __________
Artifact SHA-256: __________
Reviewer/date: __________
Outstanding findings and approved residual risks: __________
Decision (hold / approve prerelease): __________

A vulnerability audit is not an exhaustive source or business-logic audit. Signature matching is not proof of behavioral or PHPDoc compatibility. An RC approval is not stable production approval.
