# 056 acceptance — all gates initially open

Record the reviewer, exact commit, dated CI run URLs, sanitized evidence and decisions.
The JSON record is an assertion by a reviewer, not a signature or independent verifier.
Keep actual evidence and approval files outside the published repository.

- [ ] 053-I security consolidation reviewed and tested.
- [ ] 054 candidate QA, API snapshot review and actual VCS RC install completed;
  annotated v0.1.0-RC1 exists and points to the accepted commit.
- [ ] 055 staging preflight, healthy HTTP readiness, backup/restore, migration rollback
  rehearsal, queue/scheduler and monitoring checks accepted.
- [ ] Every difference from the recorded RC commit to the stable commit reviewed.
- [ ] PHP 8.4 and 8.5 CI passed including unit tests, analysis and style checks.
- [ ] Existing application smoke/feature tests passed, including route, ORM, auth,
  sessions, CSRF, filesystem, cache, encryption, mail, queue, scheduler and health as
  applicable. Record justified skips (e.g. Windows symlink unavailability).
- [ ] Fresh starter dependency install, smoke and actual HTTP checks passed locally.
- [ ] Composer metadata, MIT file, public tracked files and archive contents reviewed.
  Scan for secrets and private app code; path checks alone are insufficient.
- [ ] Distribution channel, package ownership, support and vulnerability reporting
  arrangements confirmed. No automatic publish.
- [ ] Final stable exact commit, annotated tag and clean checkout reviewed.
- [ ] Stable archive built and checksum verified. Review final artifact before distribution.
- [ ] Fresh composer install from approved release source and exact lock/reference
  verified. If distribution needed to run this check, use a controlled staging VCS
  repository first; repeat against actual registry immediately after authorized publication.

The initial approval record cannot be used unchanged. Filling true gate values without
evidence defeats the policy. No automatic claim of acceptance or certification.
