# Gather Besetzung probe language label behind BesetzungList

Status: done
Blocked by:

Where: `src/casting-view.php` — line 6. After ticket 58 moved Besetzung index queries into `BesetzungList::load`, the template still calls `sprache($d, $probe)` to show the probe language next to day and start.

Problem: Language display for the selected Probe changes with the Besetzung read model, but the call still sits in the HTML. Editing which language string the index shows means touching the view instead of the load module. Continues ticket 58; parallel to the leftover Disposition template reads.

Signal: Missing locality (`sprache` left in the template after the gather) and heat (`src/casting-view.php` — 6 of the last 300 commits). Low risk: resolve the label in `BesetzungList::load` and pass a string into the view.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 66 and 68 in one merge unit (same leftover list / Tagesplan surface; larger merge unit). See ticket 66 for the full plan text. This merge request delivers the whole of tickets 66, 67 and 68.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/66-68-list-aushang` delivers tickets 66, 67 and 68 together.

Tip: `c1be99492e65e22ea63f2ed7873e7522228dd9e8` (rework tip after Driver request-changes; use git rev-parse)

See ticket 66 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/66-68-list-aushang, then set tickets 66-68 Status: done.

### Merged

Branch `refactor/66-68-list-aushang` merged into `main` (local ff-only).
