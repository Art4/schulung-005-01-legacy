# Deepen RehearsalCall by splitting einsatz validation and insert

Status: done
Blocked by:

Where: `src/RehearsalCall.php` — `einsatz()` from line 39, the body deepened at top level in ticket 37 from `DispositionController::aufrufAction`.

Problem: Choosing Rolle / Person / Ensemble, validating Bestellfenster bounds, rejecting frozen Ensemble inserts, and writing the `slot` row still sit in one dense private method. PHPMD at default codesize limits reports cyclomatic complexity 15 and NPath complexity 240 on `einsatz` (thresholds 10 / 200). The extract moved the seam; the module is still shallow relative to the Bestellung insert rules it hides.

Signal: Tooling pressure (PHPMD CyclomaticComplexity / NPathComplexity at default limits) — evidence: `src/RehearsalCall.php:39`. Continues ticket 37.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 48 and 49 in one merge unit (same Disposition leftover surface; larger merge unit). See ticket 48 for the full plan text (RehearsalClash extract, DispositionFreeze gather, RehearsalCall einsatz deepen). This merge request delivers the whole of tickets 48, 49 and 50.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/48-50-disposition-deepen-gather` delivers tickets 48, 49 and 50 together.

Tip: `8dde489eb1c4c65be454d91ed87d31979feec1ca` (branch tip; use git rev-parse)

See ticket 48 for pin, change and checks. Merge after Driver approval: `git checkout main && git merge --ff-only refactor/48-50-disposition-deepen-gather`, then set tickets 48–50 `Status: done`.



### Merged

Branch `refactor/48-50-disposition-deepen-gather` merged into `main` (local ff-only).
