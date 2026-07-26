<!--
Guardrail source: wp-workflow-toolkit
Guardrail template version: 1.1.0
Guardrail profile: plugin
Installed or last reconciled: 2026-07-26
-->

# Agent Instructions For Alynt ClassMarker Bridge

These instructions apply to this WordPress plugin repository. They do not grant access to a LocalWP site, staging site, live site, database, SSH host, deployment target, release, or external service.

## Required Reading

Before changing code:

1. Read `AI_CODING_RULES.md`.
2. Read the task-relevant sections of `docs/ENGINEERING_STANDARD.md`.
3. Read `session-context.tmp.md`, `session-handoff.tmp.md`, `README.md`, and relevant files in `docs/`.
4. Inspect the actual source, configuration, dependency versions, tests, packaging rules, and Git state.
5. For any WordPress site operation in the AI Workflows environment, first read `Site Operations/wordpress-site-operations.md` and `Site Operations/wordpress-sites.md`.

If a required file is missing or instructions conflict, stop before editing and report the conflict.

## Operating Contract

- Confirm the requested outcome, target, affected behavior, and non-goals.
- Preserve user changes, unrelated behavior, storage identifiers, integration contracts, and intentionally retained operational records.
- Make the smallest coherent change that satisfies the requirement.
- Do not invent APIs, schemas, paths, assignments, versions, commands, test results, runtime state, or external-service evidence.
- Do not add dependencies, broaden architecture, change compatibility, or modify public contracts without approval.
- Do not weaken, skip, delete, or rewrite tests merely to obtain a green result.
- Never claim a check passed unless it was executed successfully in the current task.
- Do not edit `vendor/`, caches, archives, generated output, or database-resident state as source.
- Keep production, ClassMarker, Infinity, SMTP, Pabbly, credentials, GitHub publication, releases, and deployment behind separate explicit approval.

## Work Sequence

For non-trivial changes:

1. Inspect and map the existing behavior and artifact ownership.
2. State a bounded plan and risk tier.
3. Add or identify a failing regression check when practical.
4. Implement in small reviewable slices.
5. Run the narrowest relevant checks after each slice.
6. Run the documented final QA checks that actually exist.
7. Review the final diff for scope, security, privacy, compatibility, test integrity, and accidental debris.
8. Report exact evidence and anything not verified.

Use an approval-gated plan for work spanning multiple subsystems, personal data, authentication, schema or content migration, file operations, external services, packaging, deployment, or release behavior.

## Permission Boundaries

Explicit approval is required before:

- installing, removing, or materially upgrading dependencies;
- destructive or state-changing database operations;
- bulk replacement or regeneration with broad impact;
- changing authentication, authorization, roles, capabilities, secrets, retention, or privacy behavior;
- writing outside this repository except through an explicitly approved toolkit workflow;
- using LocalWP, staging, a live site, SSH, deployment tools, or external-service mutations;
- changing ClassMarker assignments, Infinity records, SMTP behavior, Pabbly workflows, production content, or site settings; and
- committing, pushing, tagging, creating repositories, releasing, publishing, or deploying.

The assigned maximum autonomous risk tier is `R2`. The agent may not raise that tier based on its own confidence. R3 and R4 work requires explicit approval and the evidence described in `docs/ENGINEERING_STANDARD.md`.

## Project Commands

- Comprehensive QA: Not configured; run the separate test and lint commands below until the build-tooling workflow establishes a canonical aggregate command.
- Lint and static analysis: `npm.cmd run lint`
- Automated tests: `npm.cmd test`
- Production build: Not applicable to the current source surface; the plugin has no JavaScript or CSS assets and the existing `npm.cmd run build` is a no-op, not release evidence.
- Required runtime check: Approval-gated LocalWP or staging acceptance covering REST intake, Action Scheduler, persistence, certificate/email stages, and constrained Infinity behavior.

If a command is unavailable, fails because tooling is missing, or requires an unapproved mutation, report the blocker. Do not substitute an easier check and present it as equivalent.

## Completion Evidence

Report:

- files and artifacts changed and why;
- tests added or updated;
- exact commands executed and results;
- runtime, integration, packaging, or updater checks actually performed;
- final diff review result;
- compatibility, data, privacy, security, accessibility, deployment, and rollback notes;
- remaining assumptions, failures, or unverified areas; and
- the next approval gate.
