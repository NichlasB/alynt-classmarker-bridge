<!--
Guardrail source: wp-workflow-toolkit
Guardrail template version: 1.1.0
Guardrail profile: plugin
Installed or last reconciled: 2026-07-26
Project customizations must be preserved during updates.
-->

# Alynt ClassMarker Bridge Coding Rules

## Project Identity And Compatibility

- Project type: WordPress plugin
- Project slug: `alynt-classmarker-bridge`
- Text domain: `alynt-classmarker-bridge`
- PHP, hook, option, table, handle, and DOM prefixes: `Alynt_ClassMarker_Bridge`, `ALYNT_CLASSMARKER_BRIDGE`, `alynt_classmarker_bridge`, and `acmb` as established by context
- PHP namespace: `Alynt\ClassMarkerBridge`
- Minimum PHP: 7.4
- Minimum WordPress: 6.0
- Multisite support: Unknown; do not claim or broaden multisite support without dedicated review and tests.

These values are compatibility contracts. Do not raise minimum versions, rename public identifiers, or change declared support without explicit approval and corresponding documentation.

## Architecture And Scope

- Root plugin file: `alynt-classmarker-bridge.php`
- Keep the root file focused on metadata, constants, lifecycle hooks, and bootstrap.
- Runtime classes live in `includes/`; tests live in `tests/`; operational and release contracts live in `docs/`.
- Follow the existing class-per-responsibility architecture unless an approved plan changes it.
- Prefer WordPress APIs and established project abstractions over parallel frameworks.
- Do not add JavaScript/CSS build tooling, asset directories, or frontend surfaces without a genuine product requirement.
- Do not edit generated, vendored, dependency, cache, archive, or export output as source.

## Public And Storage Contracts

Preserve unless an approved migration or deprecation plan exists:

- Settings options: `alynt_classmarker_bridge_settings` and `alynt_classmarker_bridge_db_version`.
- Custom tables: `{$wpdb->prefix}acmb_events` and `{$wpdb->prefix}acmb_sequences`.
- REST route: `POST alynt-classmarker-bridge/v1/results`.
- Action Scheduler group: `alynt_classmarker_bridge`.
- Action hooks: `alynt_classmarker_bridge_process_event`, `alynt_classmarker_bridge_sync_infinity`, `alynt_classmarker_bridge_retry_stage`, and `alynt_classmarker_bridge_retention_cleanup`.
- Admin actions: `acmb_export_routes` and `acmb_retry_stage`.
- ClassMarker event keys, route IDs/revisions, route snapshots, document-number reservations, stage statuses, retry audit fields, and idempotency behavior.
- Server-only secret constants: `ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET` and `ALYNT_CLASSMARKER_BRIDGE_INFINITY_TOKEN`.
- ACG compatibility requirement: Alynt Certificate Generator 0.3.0+ and its Action Scheduler runtime.

Keep activation, migration, deactivation, uninstall, and retention behavior explicit. Uninstall intentionally preserves configuration and operational records; do not introduce destructive cleanup merely to satisfy a generic convention.

## WordPress Security

- Treat request data, stored event data, remote responses, imported routes, and user-controlled markup as untrusted.
- Validate structural and business constraints, sanitize for storage, and escape for the final output context.
- Preserve exact raw-body HMAC verification, constant-time comparison, payload limits, JSON-only intake, and the fixed Infinity API origin.
- Authorize admin operations with `manage_options` or a narrower approved capability and verify request intent with nonces.
- Use prepared SQL values and allowlist dynamic identifiers.
- Never persist or log passwords, secrets, raw tokens, cookies, authorization headers, webhook headers, raw ClassMarker payloads, or unnecessary student data.

## Privacy And Observability

- The event ledger is the canonical operational evidence surface; extend its redacted health/status model instead of adding a parallel sensitive-data log by default.
- Preserve data minimization, administrator-only event visibility, bounded retention, retry auditability, and safe route export.
- Treat normalized student identity and result data as personal data.
- Any new export, diagnostic, logging, retention, or support capability requires explicit privacy analysis and approval when it changes exposure or lifecycle.

## Site Operations Boundary

- Repository instructions do not authorize LocalWP, staging, or live-site work.
- In the AI Workflows environment, follow `Site Operations/wordpress-site-operations.md` and the local site registry before site-specific work.
- Require a confirmed site key and mode: `local-first`, `local-only`, or `live-only`.
- Check Novamira MCP before substantive LocalWP work when a LocalWP target is in scope.
- For direct LocalWP SQL on Windows, resolve current site metadata and use LocalWP's bundled `mysql.exe`; do not start with `wp-load.php` or generic PHP MySQL access.
- Require read-only preview before destructive LocalWP SQL and explicit approval before every live write or deployment.

## Test Integrity And Verification

- Test observable contracts and failure behavior at the layer that can prove them.
- Prefer red-to-green regression evidence for confirmed defects when practical.
- Do not remove assertions, add skips, lower thresholds, replace required integration evidence with mocks, or alter expected output solely to make checks pass.
- Treat PHPCS, unit tests, package inspection, LocalWP/staging runtime checks, and external-service acceptance as different evidence.
- Never treat inherited handoff claims or documentation statements as current runtime evidence.

## Project Workflow

- Canonical QA: Not configured; this is a build-tooling gap.
- Lint/static analysis: `npm.cmd run lint`
- Automated tests: `npm.cmd test`
- Production build: Not applicable to the current no-asset source surface; the existing no-op build script is not evidence.
- Runtime acceptance: Separately approved LocalWP or staging end-to-end validation.
- Maximum autonomous agent risk tier: `R2`

## Plugin-Specific Risk Triggers

Treat authentication, authorization, personal data, migrations, uninstall, webhooks, remote requests, concurrency, retries, external-service writes, and public API changes as R3 unless project policy is stricter. Production deployment, live writes, secrets, repository publication, tags, and releases are R4.

## Project-Specific Invariants

- One canonical ClassMarker result must not generate duplicate certificates or replay already successful email stages.
- The accepted route revision and route configuration are snapshotted so later settings changes cannot redirect existing events.
- Document-number reservations are stable across retries; gaps are not reused.
- Infinity lookup is constrained by approved folder and normalized student email; ambiguous matches fail terminally.
- Secrets remain server-side constants and never enter options, exports, event records, notices, diagnostics, fixtures, or release artifacts.
- Pabbly remains outside autonomous control and is never disabled, cancelled, or reconfigured as a side effect of local plugin work.

## Explicit Non-Goals

- Do not add LearnDash identity or course-completion behavior without an approved feature plan.
- Do not add arbitrary remote URLs, expressions, callbacks, or executable route mappings.
- Do not add a second generic log store by default.
- Do not infer production, ClassMarker, Infinity, SMTP, or Pabbly state from README, handoff, or prior-session claims.
- Do not publish GitHub repositories or releases, enter credentials, operate external services, or deploy without separate explicit approval.
