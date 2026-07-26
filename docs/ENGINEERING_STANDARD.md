<!--
Guardrail source: wp-workflow-toolkit
Guardrail template version: 1.1.0
Guardrail profile: plugin
Installed or last reconciled: 2026-07-26
-->

# Alynt ClassMarker Bridge Engineering Standard

## Priority

Apply instructions in this order:

1. user-approved task scope and safety decisions;
2. repository `AGENTS.md`;
3. project-specific `AI_CODING_RULES.md`;
4. this standard;
5. repository architecture, testing, operations, and release documentation;
6. established source patterns and tool configuration.

Report conflicts before editing. Never silently select the least restrictive interpretation.

## Engineering Process

### Before editing

- Confirm behavior, non-goals, target, environment, and artifact ownership.
- Inspect Git status and preserve unrelated work. If no Git repository exists, confirm an external restore point before edit-heavy work.
- Locate entry points, callers, public contracts, context files, tests, configuration, compatibility declarations, packaging rules, and deployment boundaries.
- Trace relevant data and control flow across REST intake, normalization, routing, database persistence, Action Scheduler, ACG, email stages, Infinity, admin screens, retention, and uninstall.
- Identify the risk tier, failure modes, privacy impact, rollback path, and verification layers.

### During implementation

- Keep the patch bounded and reviewable.
- Match established naming and architecture unless those are the defect.
- Prefer explicit state, validation, idempotency, locking, and ownership over clever code.
- Handle partial failure, empty states, retries, changed redeliveries, and repeated execution.
- Add or update evidence at the layer that can actually fail for the protected behavior.
- Stop when evidence contradicts the plan.

### Before completion

- Run the narrowest relevant automated checks and the canonical aggregate QA command once it exists.
- Review the complete diff and generated/package output.
- Search for debugging debris, bypasses, new TODOs, weakened assertions, ignored warnings, credentials, payload fixtures, and accidental scope expansion.
- Distinguish checks that ran from checks that remain pending.
- Record compatibility, security, privacy, accessibility, data, performance, deployment, release, and rollback implications.

## Trust Boundaries

For each changed path, identify:

- the data source and allowed domain;
- authentication, authorization, and request-intent requirements;
- validation, normalization, sanitization, and escaping;
- storage ownership and personal-data exposure;
- output or transport context;
- failure, retry, locking, and idempotency behavior; and
- retention and deletion implications.

Escape as late as practical for the actual context. Sanitization does not replace validation, and nonces do not replace authorization.

## Plugin Lifecycle And Data

- Design activation and migrations for partial failure and safe reruns.
- Do not assume tables, options, dependencies, or scheduled actions exist.
- Preserve established option names, custom-table names, REST paths, action hooks, route snapshots, event keys, and sequence semantics.
- Validate uninstall behavior separately from deactivation.
- Preserve the intentional non-destructive uninstall policy unless an explicit, privacy-reviewed opt-in design is approved.
- Treat multisite behavior as unsupported/unknown until dedicated behavior and tests establish a contract.

## Request And Integration Surfaces

- Every REST route must have an explicit `permission_callback`; public webhook intake must authenticate the exact payload within the callback.
- Preserve HMAC validation, request-size bounds, supported payload-state checks, and safe error responses.
- Authenticate and authorize administrator actions before sensitive reads or writes.
- Bound remote timeouts, response sizes, pagination, retries, and backoff.
- Keep the Infinity base URL fixed unless an approved security design changes it.
- External-service writes require approved targets and integration evidence; mocks do not prove live compatibility.

## Database, Remote Requests, And State

- Use WordPress APIs when they preserve required semantics.
- Prepare dynamic SQL values and allowlist identifiers.
- Keep queries bounded and indexed for operational lookup paths.
- Version migrations and make reruns or recovery explicit.
- Preserve row-level locks, stage idempotency, successful-stage non-replay, and audit fields.
- Do not perform direct database inspection or writes without the applicable confirmed site workflow.
- Require an approved site workflow before LocalWP, staging, live, SSH, database, deployment, or external-service mutation.

## Errors, Privacy, And Observability

- Return useful errors without exposing stack traces, paths, SQL, secrets, provider responses, or private records.
- Use the existing event ledger, stage statuses/errors/attempts, retry audit, retention, and health surfaces as the canonical observability model.
- Log structured operational facts, not raw requests.
- Redact credentials, cookies, authorization headers, HMAC material, nonces, raw payloads, answers, download tokens, PDF paths, and unnecessary personal information.
- Do not use suppressed errors or empty catch blocks.
- Place temporary diagnostics behind an approved capability-protected system and remove them before release.

## Compatibility, Performance, And Resource Safety

- Honor PHP 7.4 and WordPress 6.0 minimums.
- Check version-dependent APIs before use.
- Avoid unbounded loops, queries, recursion, remote calls, file reads, or in-memory data construction.
- Keep cleanup batches, remote pagination, and retry counts bounded.
- Cache only when invalidation, privacy, multisite scope, and failure behavior are understood.
- Never optimize by removing authentication, authorization, validation, escaping, accessibility, observability, or meaningful tests.

## Testing Standard

Use the lowest-cost layer that faithfully proves the contract:

| Layer | Appropriate evidence |
|---|---|
| Static/lint | Syntax, WordPress Coding Standards, configured rules |
| Pure unit | Deterministic normalization, routing, eligibility, mapping, retry decisions |
| WordPress integration | Hooks, settings, options, lifecycle, Action Scheduler registration |
| Database/migration | Schema, upgrade, rerun, locking, idempotency, retention |
| REST | HMAC, payload constraints, validation, response and error contracts |
| Runtime acceptance | Real WordPress request path, queue execution, persistence, ACG coordination |
| Controlled external integration | Separately approved ClassMarker, SMTP, and Infinity behavior |
| Packaging/updater | ZIP root, runtime files, exclusions, version metadata, updater staging |

Mocks must not bypass the boundary being claimed as tested. Flaky tests require diagnosis; retries are not a default fix.

## Risk Tiers And Authorization

The user or repository policy assigns the maximum tier. The agent cannot promote itself.

| Tier | Typical work | Minimum control |
|---|---|---|
| R0 | Read-only explanation, inventory, planning | Evidence-backed report |
| R1 | Documentation, tests, formatting, bounded mechanical changes | Diff review and relevant checks |
| R2 | Bounded code without sensitive-state or public-contract changes | Plan, automated gates, final review |
| R3 | Authentication, privacy, migrations, webhook contracts, remote trust, personal data, external-service writes | Explicit approval, strong/human review, integration evidence |
| R4 | Production deployment, live writes, secrets, repository/release publication, irreversible operations | Separate operational workflow and explicit approval; never autonomous by default |

This repository's approved maximum autonomous tier is `R2`.

## Canonical QA Contract

- Comprehensive QA: Not configured; route this gap through `ADD_BUILD_TOOLING_PROMPT.md`.
- Lint and static analysis: `npm.cmd run lint`
- Automated tests: `npm.cmd test`
- Production build: Not applicable to the current source surface; there are no JavaScript or CSS assets, and the existing no-op script is not release evidence.
- Runtime acceptance: Approval-gated LocalWP or staging webhook-to-queue-to-stage validation.

If a check is missing, record a tooling gap. Do not redefine completion around the checks that happen to exist.

## Plugin Packaging

- Build from documented source inputs.
- Inspect the ZIP root, runtime PHP, documentation, translations, and exclusions.
- Do not include repository metadata, tests, Composer development dependencies, caches, local tooling, agent instructions, secrets, temporary workflow files, logs, or prior archives.
- Preserve required runtime dependencies supplied through the documented ACG/Action Scheduler contract.
- Updater version metadata, repository metadata, tags, releases, and staging installation each require their applicable workflow and approval.

## Required Completion Report

```text
Outcome: [completed / partially complete / blocked]
Risk tier: [R0-R4 and rationale]
Files and artifacts changed:
- [path or artifact — reason]
Verification executed:
- [exact command or runtime check — result]
Diff and ownership review:
- [scope, security, compatibility, generated/database-resident artifacts]
Implications:
- [security, data, compatibility, performance, accessibility, deployment, rollback]
Not verified:
- [item and reason]
Next approval gate:
- [action or none]
```
