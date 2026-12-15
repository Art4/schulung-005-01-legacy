# Introduce Roave Backward Compatibility Check

Status: wontfix

Search words: Roave Backward Compatibility Check, roave-backward-compatibility-check

Add Roave Backward Compatibility Check so changes that break the autoloaded API are caught before merge. Ticket 01 (CI Runner) is `wontfix`, so fulfilment is a local green run on the default branch until CI exists.

**Merge request will contain:** documentation or a script invoking `roave-backward-compatibility-check` (global install, not in `composer.json`), and any `.roave-backward-compatibility-check.xml` ignores required for the current release. No unrelated refactors.

## Comments

### Rejection

Declined Stage: Roave Backward Compatibility Check (tool: roave-backward-compatibility-check).

Reason: Stage `applies_when` is not met — the tracker has no **BC promise** operation (promise unsettled), the repository has no Git tag in the form `x.y.z`, and this app is not a SemVer-published package with external API consumers. Roave needs a tagged release baseline; it does not apply here.
