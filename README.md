# Milestone 056-R — Integration audit and repair overlay
This is a remediation of 056, not a new roadmap stage. Read AUDIT.md first.
MILESTONE-INVENTORY.tsv records 445 artifact paths and SHA-256 values, with CRLF
normalized for comparison. CHANGED-FILES.tsv and RECOVERY.diff identify every
replacement. overlay/ contains complete source files relative to the caremi root.

## Apply safely (Git Bash on Windows)

Use a development copy or backup/commit BOTH repositories first. Extract outside
the working repository. Review RECOVERY.diff and CHANGED-FILES.tsv.

```bash
cd /c/xampp/htdocs/caremi
EXTRACTED="/c/path/to/careminate-056-R"
(cd "$EXTRACTED" && sha256sum -c SHA256SUMS)
# After reviewing complete replacement files:
cp -R "$EXTRACTED/overlay/." .
git status --short
git -C framework status --short
```

No .env, vendor, database rows, credentials, migration replacements, release
baseline, tags, or real storage contents are included. Do not replace the existing
.env with .env.example. If your PRIVATE_UPLOAD_ROOT is still storage/uploads,
review and create that private directory or deliberately select storage/private.
Do not move existing uploads without reviewing storage references.
Confirm PHP extensions via php -m. Run only in the isolated local development copy.

## Reconcile the Composer locks

The fixed manifests intentionally restore the 8.4 series and add missing
dependencies; existing locks are stale. Preserve a copy/diff for review.
Do not use --ignore-platform-reqs or edit composer.lock manually.
Run Composer updates locally, review the resolution, and commit approved locks.

```bash
cd /c/xampp/htdocs/caremi/framework
php -v
composer --version
composer update --with-all-dependencies
composer validate --strict
composer check-platform-reqs
composer style:fix
composer check
composer audit --locked
```

The framework's production deployment guard still requires PHP 8.5.12+. PHPUnit
13 and the observed locked Symfony packages require at least PHP 8.4.1; test latest
8.4 and 8.5 patch versions to preserve both minors. If an actual 8.4 test fails,
resolve it before accepting the stable release rather than changing the roadmap.

```bash
cd /c/xampp/htdocs/caremi
composer update --with-all-dependencies
composer validate --strict
composer check-platform-reqs
php tests/Smoke/bootstrap-recovery.php
bash tools/release/verify-recovered-application.sh
bash tools/release/verify-application.sh --local
```

The first smoke uses synthetic settings and a temp maintenance directory; the
last two scripts should run on an isolated development copy, never a production
application. The existing security-integration smoke uses synthetic services.
Perform any database/migration/worker smoke tests in the separately isolated
staging environment from 055, not on real customer records.

## Complete the 054/056 API gate

```bash
cd /c/xampp/htdocs/caremi/framework
php tools/release/test-stable-approval.sh
php tools/release/api-snapshot.php capture > ../careminate-api-baseline.review.json
```

Review the generated JSON and public API, including comparison with old reviewed
baseline from your Git history if one exists. Do not overwrite a known baseline
simply to silence a regression. Only after approval, install the reviewed baseline:

```bash
cp ../careminate-api-baseline.review.json release/api-baseline.json
php tools/release/api-snapshot.php check
bash tools/release/verify-framework.sh
git tag --list 'v0.1.0*'
```

Commit source, reviewed locks, and reviewed baseline in the correct repositories.
Run both CI matrices, complete 053-I security and 055 staging acceptance, then
follow the original 056 docs/DISTRIBUTION.md. A stable tag must not be created
merely to force the gates to pass; prior accepted RC and commit ancestry needed.

## Go/no-go
If all runtime/CI/staging gates pass and the owner accepts 056, continue to 057.
Otherwise provide the exact failing command output for targeted fixes. No roadmap
change or automatic release action is part of this recovery.
