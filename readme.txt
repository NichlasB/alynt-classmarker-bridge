=== Alynt ClassMarker Bridge ===
Contributors: alynt
Tags: classmarker, certificates, webhooks, automation
Requires at least: 6.0
Tested up to: Not yet runtime-verified
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Receives authenticated ClassMarker results and coordinates idempotent Alynt certificate, email, and Infinity workflows.

== Description ==

Alynt ClassMarker Bridge is a companion for Alynt Certificate Generator. It accepts HMAC-authenticated ClassMarker result webhooks, stores minimized operational event data, selects immutable route snapshots, coordinates certificate and email stages, and performs constrained Infinity reconciliation.

The plugin includes redacted administrator event status, bounded retries, queue recovery after a transient enqueue failure, retention cleanup, safe route import/export, optional aggregate-only health reporting, and non-production fixture support. Downstream adapter and Infinity failures are handled fail-closed so uncertain results cannot create or update an unintended record. Aggregate diagnostics are off by default and never contain event rows, identifiers, personal data, payloads, routes, error messages, secrets, or tokens. Provider secrets remain server-side constants and are not stored in WordPress options or exports.

Runtime, external-service, and production state must be verified against a named target. Installing this package does not authorize ClassMarker, Infinity, SMTP, Pabbly, credential, or deployment changes.

== Installation ==

1. Upload the approved `alynt-classmarker-bridge` release folder or ZIP through WordPress Plugins administration.
2. Activate Alynt Certificate Generator 0.3.0 or later and confirm Action Scheduler is available.
3. Activate Alynt ClassMarker Bridge on the confirmed target.
4. Define the ClassMarker and Infinity secrets outside version control.
5. Configure routes disabled and follow the approval gates in the bundled operations documentation.

== Frequently Asked Questions ==

= Where are provider secrets stored? =

They are defined as server-side constants and are never saved in WordPress options, route exports, or event diagnostics.

= Does deleting the plugin remove its records? =

No. Uninstall intentionally preserves configuration and operational records. Bounded retention cleanup is the supported lifecycle.

= Does activation change ClassMarker, Infinity, SMTP, or Pabbly? =

No. Those operations require separate target-specific approval and validation.

== Changelog ==

= 0.1.0 =

* Initial bridge lifecycle, authenticated webhook intake, immutable routing, recoverable event queueing, fail-closed staged processing, retries, retention, administrator tooling, tests, and operations documentation.

== Upgrade Notice ==

= 0.1.0 =

Initial independently versioned release. Complete the documented runtime and external-service gates before enabling routes.
