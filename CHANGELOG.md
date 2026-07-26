# Changelog

All notable changes to this project are documented in this file.

## [0.1.0] - 2026-07-26

### Added

- Added bridge lifecycle, settings, server-constant secret status, route import/export, and immutable route validation.
- Added authenticated ClassMarker REST intake, normalized event snapshots, event/regrade idempotency, and Action Scheduler processing.
- Added ACG generation/retry adapter, stage outcomes, bounded retries, and document-number reservations.
- Added constrained direct Infinity lookup/upsert client, redacted event administration, retention cleanup, and uninstall-preserve policy.
- Added dependency fail-closed behavior, manual-retry audit records, release exclusions, and operator/release documentation.
- Added PHPUnit/PHPCS development scaffolding and focused unit/contract coverage.
- Added an opt-in, non-production WP-CLI fixture runner for controlled ClassMarker route validation using only synthetic `.test` identities and a unique fixture result ID.
- Added accessible event-status filtering, operational-identifier search, bounded pagination, the generated translation template, and the plugin language-directory declaration.
- Added aggregate health repositories, focused event-query services, isolated Infinity processing, completion/error/notification state services, and adversarial regression coverage for the release candidate.

### Changed

- Deferred bridge runtime registration until Action Scheduler is available.
- Reduced administrator event queries to the fields required for display and manual retry authorization, and reused aggregate status counts in diagnostics.

### Fixed

- Corrected final completion-state calculation after Infinity succeeds.
- Fixed Infinity item pagination to use the provider's opaque `after` cursor, allowing email reconciliation in folders with more than 100 records.
- Fixed administrator-recipient fallback for legacy or manually seeded route snapshots that omit the optional route-level recipient key.
- Suppressed the expected unique-key database notice during idempotent webhook redelivery while preserving duplicate and changed-result reconciliation.
- Recovered an accepted `received` event when an unchanged ClassMarker redelivery follows a transient queue failure, without requeueing an event already marked `queued`.
- Required exact JSON media types and bounded group-user and route identifiers before storing fixed-width event keys.
- Made ACG adapter contract failures and Infinity transport, malformed-response, pagination-exhaustion, and ambiguous-match conditions fail closed.
- Marked the database schema current only after both custom tables can be verified, and surfaced retention deletion failures to the scheduler.

## Deferred

- Confirmed WordPress runtime, ClassMarker verification, SMTP delivery, direct Infinity write validation, pilot/cutover, and release packaging remain separate approval gates.
- LearnDash identity and course-completion integration are out of scope for this release.
