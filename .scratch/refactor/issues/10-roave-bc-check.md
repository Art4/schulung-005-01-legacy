# Introduce Roave Backward Compatibility Check

Status: wontfix

Search words: Roave Backward Compatibility Check, roave-backward-compatibility-check

Add Roave Backward Compatibility Check so changes that break the autoloaded API are caught before merge. Ticket 01 (CI Runner) is `wontfix`, so fulfilment is a local green run on the default branch until CI exists.

**Merge request will contain:** documentation or a script invoking `roave-backward-compatibility-check` (global install, not in `composer.json`), and any `.roave-backward-compatibility-check.xml` ignores required for the current release. No unrelated refactors.

## Comments

### Rejection

Declined Stage: Roave Backward Compatibility Check (tool: roave-backward-compatibility-check).

Reason: **BC promise** is `none` (no external API consumers). Human confirmed: only business logic must stay unchanged; Roave BC Check and `art4/rector-bc-library` are not wanted. Stage `applies_when` also fails (no SemVer tags).
