# Operations runbook

## Before enabling a route

1. Confirm the runtime target and verify ACG/Action Scheduler health.
2. Define both bridge secrets outside version control.
3. Validate ACG certificate/email templates, Infinity folder/attribute IDs, and administrator recipient.
4. Import the route disabled, inspect its immutable IDs, then record and confirm the final Pabbly document number.
5. Obtain the separate approval required for ClassMarker verification and controlled test delivery.

Changing a route later affects only webhooks accepted after the change. Each accepted event stores the selected route ID, revision, and configuration snapshot so that processing and audit recovery use the original mapping.

## Event states

`awaiting_grading` and `not_qualified` do not issue certificates. `rejected` identifies a disabled/unmapped result. `partially_completed` means one or more downstream stages remains pending or retryable. `review_required` identifies a post-issuance changed result that needs review. `failed_terminal` requires configuration or data correction; it is not automatically retried.

## Recovery

- Use the Event administration screen to retry a visible retryable stage. This does not repeat a successful certificate or email stage.
- If initial Action Scheduler queueing fails, ClassMarker may redeliver the same signed result: an unchanged event still in `received` is queued for recovery, while an event already marked `queued` is not queued again.
- For ACG validation errors, correct the disabled route/template mapping; do not manually resend the ClassMarker result until the bridge event is reviewed.
- For Infinity auth/schema/duplicate-email errors, correct the mapping or records and use the isolated Infinity retry.
- Treat Infinity pagination-limit, malformed-response, and ambiguous-match failures as reconciliation blockers. The bridge deliberately stops instead of creating or updating an uncertain item.
- If queue health is unavailable, retain the incoming ClassMarker webhook configuration and restore Action Scheduler before asking ClassMarker to resend.

## Aggregate health diagnostics

Aggregate diagnostics are off by default and can be enabled under **Settings → ClassMarker Bridge**. The existing Events screen then shows plugin/runtime versions, dependency and Action Scheduler readiness, retention configuration and schedule state, aggregate status counts, retryable-event count, and the last-event/next-retry timestamps.

The JSON health export requires `manage_options` and a valid nonce. It is intentionally allowlisted: it contains no event rows, identifiers, names, email addresses, payloads, routes, error messages, secrets, or tokens. Disabling diagnostics stops these aggregate queries and the export but does not disable webhook processing, the event ledger, retries, or retention.

## Non-production fixture validation

Use the WP-CLI fixture runner only after explicitly confirming a staging or LocalWP target. It is intentionally disabled unless the server-side `ALYNT_CLASSMARKER_BRIDGE_ENABLE_FIXTURE_RUNNER` constant is `true`, rejects production environments, requires `--confirm=run-fixture`, requires a matching enabled route, and accepts only `acmb-fixture-*@example.test` identities.

The runner exercises the same raw-JSON HMAC verification, REST intake, event queue, certificate, notification, and Infinity stages as a ClassMarker result. Use a unique `--link-result-id` for each new fixture and reconcile the resulting bridge event before another fixture. Remove the enable constant when testing is complete.

## Retention

The bridge schedules one daily cleanup job and deletes terminal event snapshots in bounded batches. The configured retention period is clamped to 30–730 days; deactivation and uninstall deliberately preserve records for recovery and reconciliation.

## Pabbly rollback

Do not cancel or disable Pabbly automatically. A controlled pilot retains Pabbly as the rollback route until bridge events, ACG records/emails, and Infinity items reconcile. Any change to a production ClassMarker assignment, Pabbly workflow, Infinity data, or SMTP recipient requires explicit target-specific approval.
