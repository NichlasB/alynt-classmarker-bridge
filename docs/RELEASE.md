# Release checklist

This checklist prepares a bridge package only. It does not authorize a deployment, webhook change, credential entry, Pabbly cutover, Git operation, or release publication.

## Package contents

Use `.distignore` to exclude development dependencies, test tooling, local logs, and generated archives. The runtime package retains the plugin entry point, `includes/`, operational documentation, `languages/`, `README.md`, `readme.txt`, `CHANGELOG.md`, `LICENSE`, and `uninstall.php`. The bridge has no production Composer dependency; ACG supplies the required Action Scheduler runtime.

The GitHub release workflow packages one top-level `alynt-classmarker-bridge` folder and attaches `alynt-classmarker-bridge-vX.Y.Z.zip` to a published release. It runs the dependency-free no-asset build preflight, excludes development-only Composer and npm files, and does not install development dependencies.

## Updater compatibility

- Repository identity: `NichlasB/alynt-classmarker-bridge`.
- Plugin header: `GitHub Plugin URI: NichlasB/alynt-classmarker-bridge`.
- Release tags use `vX.Y.Z`.
- The version after `v` must exactly match the plugin header and `ALYNT_CLASSMARKER_BRIDGE_VERSION`.
- Published tags are immutable. Correct a defective published release with a new patch version.
- Alynt Plugin Updater uses the first attached ZIP asset and supports public GitHub repositories only.

Updater configuration does not create or publish the repository, tag, release, or asset. Those remain separately approval-gated Git operations. Local ZIP inspection, published-asset inspection, and WordPress updater acceptance are separate validation layers.

## Required local checks

1. Run `npm.cmd test` and `npm.cmd run lint` from the bridge directory.
2. Run Composer manifest validation and dependency audit.
3. Run PHP syntax checks across the packaged PHP files.
4. Confirm no credentials, student payload fixtures, debug output, or temporary archives are present.
5. Compare the plugin header version, `package.json` version, and changelog entry.

The release workflow also rejects a tag when its version does not match both plugin version declarations.

## Required runtime gates

Before packaging for any environment, complete T18 on the named LocalWP or staging target. Before a production release, separately approve the ClassMarker verification, controlled result delivery, SMTP recipients, Infinity target write, pilot, Pabbly disposition, and any Git/release action.

Before claiming updater acceptance, separately verify the published ZIP and perform an approval-gated update on the confirmed LocalWP or staging target. Configuration readiness alone is not runtime evidence.

## Rollback

The current Pabbly workflow remains the rollback route until the approved pilot is reconciled. Deactivating or uninstalling the bridge preserves its settings and event records; it does not revoke provider credentials or modify ACG, ClassMarker, Infinity, SMTP, or Pabbly.
