# Hook reference

The bridge does not currently expose plugin-owned extension filters or lifecycle
actions for third-party integrations. Its named hooks are internal Action
Scheduler callbacks and WordPress administration handlers. They are documented
here for operations and troubleshooting; invoking them directly is not a stable
public API.

## Action Scheduler hooks

### `alynt_classmarker_bridge_process_event`

Processes one accepted bridge event through eligibility and certificate/email
issuance.

**Argument**

- `event_id` (int) — Stored bridge event ID.

Scheduled asynchronously in the `alynt_classmarker_bridge` group after a webhook
is accepted.

### `alynt_classmarker_bridge_sync_infinity`

Runs isolated Infinity reconciliation after certificate issuance.

**Argument**

- `event_id` (int) — Stored bridge event ID.

Scheduled asynchronously in the `alynt_classmarker_bridge` group.

### `alynt_classmarker_bridge_retry_stage`

Retries one retryable downstream stage after bounded exponential backoff.

**Arguments**

- `event_id` (int) — Stored bridge event ID.
- `stage` (string) — One of `certificate`, `student_email`, `admin_email`, or
  `infinity`.

The processor refuses attempts beyond its fixed five-attempt limit. Manual
administrator retries use the same stage-specific processor but are capability,
nonce, and current-state checked before queueing.

### `alynt_classmarker_bridge_retention_cleanup`

Deletes at most 100 expired terminal event snapshots per invocation.

**Arguments**

None.

Scheduled daily in the `alynt_classmarker_bridge` group.

## WordPress administration handlers

The following hooks are registered internally and require `manage_options` plus
their corresponding nonce:

- `admin_post_acmb_export_routes`
- `admin_post_acmb_export_health`
- `admin_post_acmb_retry_stage`

These handlers are form/action endpoints, not extension hooks.
