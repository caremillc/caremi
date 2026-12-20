# Proposed support policy (requires owner approval)

- Framework package: caremillc/framework, MIT.
- Initial stable distribution: 0.1.0; the 0.x major version does not promise
  1.0-level API stability. Avoid unnecessary breaking changes and document any
  necessary ones with migration steps.
- Proposed framework PHP range: ^8.4, with tested CI on PHP 8.4 and 8.5.
  Confirm actual package constraints and dependency resolution. The 052/053-H
  production readiness platform policy is stricter than the library minimum.
- Patch versions are intended for compatible bug/security corrections; review
  regressions and run the same acceptance gates.
- Keep a changelog and migration instructions; never rewrite published tags.
- Confirm a private vulnerability-reporting channel controlled by the maintainer
  before publication; do not disclose credentials or sensitive evidence publicly.
- No guaranteed SLA, end-of-life date, security maintenance duration or public
  issue tracker is asserted here.
