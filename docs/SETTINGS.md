# Settings and route reference

The bridge is configured at **Settings → ClassMarker Bridge**. The option holds operational metadata only; credentials are never accepted through this page or its route export.

## Server constants

Define these outside source control, normally in `wp-config.php` or equivalent server configuration:

```php
define( 'ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET', '...' );
define( 'ALYNT_CLASSMARKER_BRIDGE_INFINITY_TOKEN', '...' );
```

The ClassMarker secret validates the exact raw webhook request body. The Infinity token is used only for the fixed StartInfinity API host. Neither value is written to options, exports, event records, notices, or diagnostics.

## Persisted option schema

WordPress stores the following fields together in the
`alynt_classmarker_bridge_settings` option. The settings page is a single screen;
there are no tabs. Submitted JSON fields named `infinity_attributes_json` and
`routes_json` are transport fields only and are decoded into the persisted arrays
shown below.

| Option field | Type | Default | Sanitization / validation | Description |
|---|---|---:|---|---|
| `schema_version` | string | `"1"` | Replaced with the current schema version on save. | Identifies the saved settings shape. |
| `default_threshold` | float | `80` | Cast to float and clamped to 0–100. | Qualification threshold used when a route has no threshold. |
| `event_retention_days` | int | `180` | `absint()`, clamped to 30–730. | Age after which terminal event snapshots are eligible for bounded cleanup. |
| `diagnostics_enabled` | bool | `false` | Boolean checkbox normalization. | Enables the aggregate-only health panel and JSON export. |
| `document_number_seed` | int or null | `null` | Empty becomes null; otherwise `absint()`. | Last number issued by the previous Pabbly workflow. |
| `seed_confirmed` | bool | `false` | Boolean checkbox normalization. | Records the operator's explicit cutover-value confirmation. |
| `admin_recipient` | string | `""` | `sanitize_email()`; an invalid non-empty value rejects the save. | Fallback administrator certificate/exception recipient. |
| `infinity_workspace_id` | string | `"7988"` | `sanitize_text_field()`; must remain non-empty. | Approved immutable Infinity workspace ID. |
| `infinity_board_id` | string | `"SXbQeoRaeCt"` | `sanitize_text_field()`; must remain non-empty. | Approved immutable Infinity board ID. |
| `infinity_api_version` | string | `"2.1.0"` | `sanitize_text_field()`; must remain non-empty. | Infinity API version sent by the bridge. |
| `infinity_attributes` | array<string,string> | `[]` | JSON object; allowlisted keys and `sanitize_text_field()` values. | Immutable Infinity attribute and Yes-label IDs. |
| `routes` | array<object> | `[]` | JSON list; each route is normalized, uniquely identified, unambiguous, and dependency-checked. | Immutable ClassMarker-to-ACG/Infinity route definitions. |

The bridge also stores `alynt_classmarker_bridge_db_version` internally. It is a
string schema marker with no administrator UI and is updated only after both
custom tables have been verified.

## Global settings summary

| Setting | Purpose | Valid value |
|---|---|---|
| Default threshold | Qualification threshold for a route that does not set its own value. | 0–100; the approved default is 80. |
| Event retention | Time terminal event snapshots are retained. | 30–730 days; default 180. |
| Aggregate diagnostics | Enables the administrator health panel and safe JSON health export. | Off by default; explicit administrator opt-in. |
| Document-number seed | Last number issued by the previous Pabbly workflow. | Non-negative integer; must be explicitly confirmed before issue. |
| Administrator recipient | Fallback recipient for the administrator certificate email. | Valid email address. |
| Infinity workspace/board/API version | Immutable target metadata. | Non-empty approved values. |
| Infinity attributes | Attribute IDs used for update/create. | All required IDs and the Yes label ID. |

The bridge will not enable a route if the required Infinity mapping or administrator recipient is missing.

Aggregate diagnostics do not control the operational event ledger, stage status, retry audit, or retention. When enabled, the health report uses allowlisted environment readiness fields and aggregate event counts only. It never includes event identifiers, names, email addresses, payloads, route mappings, error messages, provider credentials, or tokens.

## Route selectors

A route uses immutable ClassMarker IDs, not a test title or student name. Matching precedence is:

1. Exact test + assignment type + assignment ID.
2. Exact test + assignment type with no assignment ID.
3. Exact test only (`assignment_type: "any"`).

Only one enabled route may own a selector. The matching route is stored with the event at webhook acceptance, including its route ID, revision, and JSON snapshot. Editing a route therefore affects only future accepted events.

## Required route fields

Each route needs a non-empty variable map, certificate template, distinct student/admin ACG email templates, Infinity folder ID, course/certificate titles, and an immutable test selector. Enabled routes are checked against the currently registered ACG objects: the certificate template and both enabled email templates must exist and be linked correctly.

`variable_map` values are restricted to approved `event.*` properties, route titles, the reserved document number, formatted completion dates, and literal `constant:` values. Expressions, callbacks, arbitrary code, and unrecognized sources are rejected.

## Safe export and import

The export contains safe route and Infinity mapping metadata only. It omits server constants and the administrator email recipient. Import validates all routes as one set; invalid JSON, duplicate route IDs, ambiguous enabled selectors, unavailable ACG templates, or incomplete dependencies leave the previous settings unchanged.

## Recommended configuration sequence

1. Confirm the runtime target and ACG/Action Scheduler health.
2. Define server constants without placing them in a repository.
3. Enter the verified Infinity identifiers and administrator recipient.
4. Import every route disabled and verify its immutable IDs and templates.
5. Record and confirm the final Pabbly document number.
6. Enable only the approved pilot route after the separate runtime/ClassMarker approval gate.
