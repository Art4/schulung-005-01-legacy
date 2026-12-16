# Deepen DayBoard by splitting aushang publication steps

Status: done
Blocked by:

Where: `src/DayBoard.php` — private `aushang` (from line 139). Tickets 41 and 56 deepened Tagesplan ops and Zusatz checks; `aushang` still packs the duplicate-Aushang guard, `publication` insert, `published` row copy, `DispositionFreeze::festschreiben`, and journal notes in one method.

Problem: Publishing a Tagesplan is one Geschäftsregel path (Aushang → published snapshot → freeze confirmed Proben → Freigabe notes), but the steps are unnamed in one body. Changing freeze-on-publish or the published-row shape means reading the whole block. Continues tickets 41 and 56.

Signal: Understandability (dense publication lifecycle) and heat (`src/DayBoard.php` — 7 of the last 300 commits). Domain criticality: Aushang locks the day’s confirmed Proben. Low risk: split into named private helpers; public `apply` seam unchanged.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 66 and 67 in one merge unit (same leftover list / Tagesplan surface; larger merge unit). See ticket 66 for the full plan text. This merge request delivers the whole of tickets 66, 67 and 68.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/66-68-list-aushang` delivers tickets 66, 67 and 68 together.

Tip: `c1be99492e65e22ea63f2ed7873e7522228dd9e8` (rework tip after Driver request-changes; use git rev-parse)

See ticket 66 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/66-68-list-aushang, then set tickets 66-68 Status: done.

### Merged

Branch `refactor/66-68-list-aushang` merged into `main` (local ff-only).
