# Public API guide — initial boundary proposal

The authoritative API baseline is the reviewed 054 release/api-surfaces.json plus
the generated snapshot in the actual framework repository. Run:

```bash
php tools/release/api-snapshot.php check
```

Do not regenerate a snapshot solely to hide an incompatible change. Review actual
signatures and behavior, including error semantics, before committing a new snapshot.
Interfaces in that manifest are proposed supported surfaces; internal implementation
classes, undocumented helpers and testing fixtures are not promised as extension APIs.

## Application setup
Use Foundation Application with the application directory, load the environment
before calling config closures, then register providers, middleware and routes in
dependency order. Boot before resolving runtime services. Use the existing app
bootstrap as the integration authority.

## PSR HTTP sample
The independent starter illustrates request handling through PSR-15, framework
ResponseFactory JSON, fixed routes and HealthController live/ready responses.
Read the full starter implementation for examples. Native RouterInterface and
HTTP kernel signatures must be verified from the actual framework snapshot before
documenting additional examples.

## ORM collections and pagination
Use ORM ModelQueryInterface and the recovered collection and paginator contracts
from 031-R; preserve lifecycle dispatch compatibility from 032. Verify query behavior,
pagination boundaries, model events and relationship eager loading against the
integrated application tests. Do not infer schema or method semantics from filenames.

## Extensions
Prefer contracts for validation, cache, queue, scheduler, logging, authorization,
health and other services. Keep app models and listeners under App namespaces; do
not reference framework test fixtures from production. Document required service
providers and configuration for every feature used.
