# Stable distribution runbook (maintainer-only)

Read ACCEPTANCE.md. Complete all prepublication evidence, review the exact
stable commit, and retain approval outside the source tree. Do not reuse or move
an existing tag. Changes after the approved commit require a new review.
Use your actual authorized remote; no registry name reservation or access is implied.

## 1. Confirm framework release candidate and clean checkout

```bash
cd /c/xampp/htdocs/caremi/framework
git status --short
git show v0.1.0-RC1 --no-patch
git diff --stat v0.1.0-RC1..HEAD
bash tools/release/verify-framework.sh
bash tools/release/review-tree.sh
git rev-parse HEAD
git rev-parse 'v0.1.0-RC1^{commit}'
```

Existing 054 scripts must be present. Complete local and CI evidence from 054 and
055 first. Create a copy of stable-approval.example.json outside framework, set exact
commit IDs, reviewer, evidence reference and boolean gates only after real sign-off.
The release tools require the RC commit to be an ancestor of the stable commit.
Approval does not authenticate the reviewer; restrict and independently verify it.

## 2. Create and build the stable tag only after approval

```bash
APPROVAL="/c/path/to/release-evidence/stable-approval.json"
OUTPUT="/c/path/to/empty-release-output"
mkdir -p "$OUTPUT"
php tools/release/verify-stable-approval.php "$APPROVAL" "$(git rev-parse HEAD)"
```

After the approval command succeeds and a human confirms the exact commit:

```bash
git tag -a v0.1.0 -m "Careminate Framework 0.1.0"
bash tools/release/build-stable.sh "$APPROVAL" "$OUTPUT"
(cd "$OUTPUT" && sha256sum -c careminate-framework-0.1.0.zip.sha256)
```

The builder requires an existing annotated tag and matching HEAD, verifies the
approval and RC ancestry, runs 054 gates, rechecks the working tree and writes a ZIP,
checksum and commit record. It neither signs nor pushes artifacts. Use a new exclusive
output directory. Before publishing, inspect the archive for secrets and unintended
tracked files; do not assume git archive excludes private content.

## 3. Controlled install before public release

Use an authorized staging VCS repository containing the reviewed tag, if available.
From a fresh copy of starter (not local path-installed starter):

```bash
composer config repositories.careminate vcs 'YOUR_AUTHORIZED_VCS_URL'
composer update
php tools/release/check-stable-installed.php --stable YOUR_REVIEWED_40_HEX_COMMIT
composer smoke
composer audit
```

Replace placeholders, do not embed tokens in URLs. Keep Composer credentials outside
the repository. Validate the application lock. The installed check rejects path
repositories in stable mode.

## 4. Optional public distribution

Only an authorized maintainer may push the reviewed tag and configure Packagist or
a private Composer registry. Composer derives stable versions from VCS tags; retain
the library name caremillc/framework and avoid hardcoding the library version field.
Review https://getcomposer.org/doc/02-libraries.md and registry requirements.
Before allowing dependency updates in real applications, perform a clean registry
installation, compare commit metadata, rerun tests and communicate the final release.
Do not overwrite a released tag; fix forward with a reviewed patch release.
