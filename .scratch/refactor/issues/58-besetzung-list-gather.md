# Gather Besetzung index loading behind one read module

Status: done
Blocked by:

Where: `src/casting.php` — `BesetzungController::indexAction` from line 52, plus query blocks still inside `src/casting-view.php` (probe roles / cover / day probe list). The controller loads the selected Probe and the Stammbesetzung role table, then the view runs further SQL for Einzelabdeckung options and the day’s Proben list.

Problem: What changes together for the Besetzung read surface lives apart — controller queries, view-side queries, and markup. Ticket 54 gathered Disposition list loading the same way; Besetzung was left on the controller. A change to which rows the index needs forces reading both `casting.php` and `casting-view.php`.

Signal: Missing locality — evidence: `src/casting.php:52`, `src/casting-view.php:6`, `:39`. Hot spot: `src/casting.php` in 11 of the last 300 commits. Parallel to ticket 54 (`DispositionList`). Low risk: extract a load module, slim the action, leave the view consuming the same locals.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 57 and 59 in one merge unit (same Besetzung / Bestellung leftover surface; larger merge unit). See ticket 57 for the full plan text (`CastChange` Stammbesetzung deepen, `BesetzungList` extract, RehearsalCall `slotAendern` deepen). This merge request delivers the whole of tickets 57, 58 and 59.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/57-59-besetzung-call-deepen` delivers tickets 57, 58 and 59 together.

Tip: `40c1342fa135784a212c9f761076e34bb26a2e0e` (structure tip; use git rev-parse)

See ticket 57 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/57-59-besetzung-call-deepen, then set tickets 57-59 Status: done.

### Merged

Branch `refactor/57-59-besetzung-call-deepen` merged into `main` (local ff-only).
