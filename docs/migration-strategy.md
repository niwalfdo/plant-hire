# CakePHP → Laravel Migration Strategy

This document outlines a senior-level, incremental approach for replacing a legacy CakePHP backend with this Laravel API. It is intentionally high-level and does **not** prescribe proprietary schema details or CakePHP-specific implementation code.

## Goals

- Reduce rewrite risk by replacing one business module at a time
- Preserve observable business behaviour during transition
- Keep the Vue (or existing) clients working through controlled API contracts
- Maintain rollback options until each module is proven in production
- Eventually retire CakePHP modules without a single high-risk cutover

## Non-goals (for now)

- Big-bang rewrite of all domains
- Immediate full schema redesign without characterisation evidence
- Copying proprietary UI/branding or business rules into this demo

## Recommended migration principles

1. **Strangle, don't rewrite** — route new or replaced modules to Laravel while CakePHP continues serving untouched modules.
2. **Behaviour first** — capture current system behaviour with tests before changing internals.
3. **Contract stability** — treat API/request-response shapes as products; version or adapt when breaking changes are unavoidable.
4. **Data ownership clarity** — at any moment, exactly one system owns writes for a given aggregate/module.
5. **Operability** — every cutover needs monitoring, alerts, and a rehearsed rollback.

## Phase 0 — Establish the platform (current demo phase)

Deliverables already aligned to this strategy:

- Laravel API foundation
- Dockerised local parity
- CI quality gates
- Sanctum-ready SPA authentication model
- Health endpoint and operational baselines

Outcome: a safe landing zone for future module ports.

## Phase 1 — Discover module boundaries

Identify coarse seams in the legacy system, for example:

- Identity / users / permissions
- Customers
- Equipment catalogue
- Operators
- Hire job lifecycle
- Compliance documents
- Reporting / exports

For each module, document:

- Primary actors and use cases
- Upstream/downstream dependencies
- Tables touched (read vs write)
- External integrations (email, files, payments, etc.)
- UI entry points and API endpoints (if any)
- Risk level (revenue, compliance, safety)

Prefer boundaries that are already understood by the business, not only by table relationships.

## Phase 2 — Characterise existing behaviour

Before rewriting a module:

1. Collect representative production-like fixtures (anonymised).
2. Write characterisation tests against the legacy behaviour (or recorded responses).
3. Capture edge cases: cancelled hires, overlapping assignments, expired compliance docs, etc.
4. Record current validation rules and status transitions as executable expectations.

These tests become the acceptance suite for the Laravel replacement.

## Phase 3 — Decide data strategy per module

Choose one of these patterns per module (not one pattern for the whole system):

### A. Shared database (transitional)

Laravel reads/writes the existing tables with careful mapping.

- Pros: faster start, less dual-write complexity
- Cons: schema inertia, naming friction, risk of accidental coupling

Use when the module must be replaced quickly and schema is stable enough.

### B. Dual-write / sync (temporary)

Both systems write, or one writes and syncs to the other.

- Pros: enables shadow validation
- Cons: highest operational complexity; requires strong idempotency and reconciliation

Use sparingly for high-risk modules.

### C. New schema + migration/backfill

Laravel owns a cleaner schema; data is migrated/backfilled.

- Pros: long-term maintainability
- Cons: more upfront modelling and cutover work

Prefer for modules with known legacy schema pain.

## Phase 4 — Incremental module replacement

Suggested order heuristic:

1. Low-risk read-mostly modules (reference data)
2. Modules with clear boundaries and good test coverage
3. Core transactional modules (hire jobs) once supporting data is stable
4. Cross-cutting concerns last (complex reporting, historical reconciliation)

For each module:

1. Implement Laravel endpoints/actions
2. Port or adapt authorisation rules
3. Prove parity via characterisation + new unit/feature tests
4. Route a fraction of traffic (or an internal user group) to Laravel
5. Compare outcomes/metrics
6. Increase traffic and retire the CakePHP path

## Phase 5 — API compatibility and client strategy

Options:

- Keep legacy response shapes temporarily via API adapters/transformers
- Introduce versioned routes (`/api/v1/...`) for cleaner contracts
- Run a BFF/gateway that routes module paths to CakePHP or Laravel

The Vue SPA in this repository should consume Laravel contracts directly for new work. If an existing client depends on CakePHP-era payloads, introduce an anti-corruption layer rather than leaking legacy shapes deep into domain code.

## Phase 6 — Parallel operation

During overlap:

- Use feature flags or reverse-proxy path routing to choose the active backend per module
- Emit correlation IDs across both stacks
- Compare key business counters daily (jobs created, assignments active, compliance failures)
- Keep read models eventually consistent only where explicitly accepted

Avoid bidirectional ownership of the same aggregate.

## Phase 7 — Controlled cutover

Per-module cutover checklist:

- [ ] Characterisation tests green against Laravel
- [ ] Migration/backfill verified (row counts, checksums, spot samples)
- [ ] AuthZ matrix reviewed
- [ ] Observability dashboards and alerts ready
- [ ] Rollback switch tested
- [ ] Support runbook updated
- [ ] Stakeholder communication completed

Prefer daytime cutovers with on-call coverage for the first modules; automate later once the pattern is proven.

## Phase 8 — Monitoring and rollback

Minimum signals:

- Error rate and latency per endpoint
- Business KPIs (hire creation success, assignment conflicts, document upload failures)
- Queue depth / failed jobs
- Auth failure spikes
- Data reconciliation mismatches

Rollback strategies:

1. Route traffic back to CakePHP module path
2. Disable Laravel write feature flag
3. Restore DB only if Laravel-owned schema migrations are incompatible (avoid by designing reversible steps)

Rollback must be a configuration change whenever possible, not a code archaeology exercise.

## Phase 9 — CakePHP retirement

A module is ready for retirement when:

- Laravel serves 100% of that module's traffic for a defined soak period
- No critical defects attributable to the port remain open
- Legacy code paths have no write access
- Documentation and runbooks no longer reference CakePHP for that module
- Related CakePHP code and cron/jobs are removed in a dedicated cleanup release

Retire module-by-module. Do not wait for total completion to start deleting dead code.

## Team operating model

- Keep a shared module tracker (status, owner, risk, cutover date)
- Pair domain experts with Laravel implementers during characterisation
- Treat "parity proven" as a formal quality gate in CI/CD
- Budget time for data cleansing discovered during migration (it always appears)

## How this demo supports the strategy

- Clean API boundary ready for module-by-module exposure
- Dockerised environment for reproducible characterisation work
- CI foundation for parity/regression suites
- Externalised DB/Redis/file/log configuration for AWS parity
- Documentation and structure that discourage mixing UI and domain concerns

## Immediate next migration-ready engineering step

After this infrastructure phase is validated locally:

1. Model the first bounded context (likely Customers or Equipment)
2. Decide shared-schema vs new-schema for that module
3. Add characterisation fixtures/tests for the chosen flows
4. Implement Laravel models/migrations/endpoints behind feature flags
5. Only then build the Vue management UI for that module
