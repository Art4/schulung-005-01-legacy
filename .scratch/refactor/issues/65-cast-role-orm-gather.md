# Gather Rolle and MiniOrm beside CastChange

Status: done
Blocked by:

Where: `src/casting.php` — classes `Rolle` and `MiniOrm` (from line 3) share the file with `BesetzungController`. Tickets 32, 40 and 57 deepened `CastChange` / `wechselAction`; Rolle load/save still lives next to the HTTP index edge rather than with the Besetzung write module that uses them.

Problem: Stammbesetzung and Einzelabdeckung already depend on `MiniOrm` / `Rolle`, but a change to Rolle persistence forces reading the controller file. Persistence and HTTP listing change on different axes; the leftover casting shell mixes both. Continues tickets 40, 57 and 58.

Signal: Missing locality (Rolle persistence apart from `CastChange`) and heat (`src/casting.php` — 12 of the last 300 commits). Leverage: every Besetzung write goes through `CastChange` + `MiniOrm`. Low risk: move Rolle / MiniOrm into their own module beside CastChange; `BesetzungController` stays a thin edge.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 63 and 64 in one merge unit (same leftover Disposition / Casting surface; larger merge unit). See ticket 63 for the full plan text. This merge request delivers the whole of tickets 63, 64 and 65.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/63-65-disposition-cast-gather` delivers tickets 63, 64 and 65 together.

Tip: `3f621156755f1d9254699bad878b48a73c30563f` (structure tip; use git rev-parse)

See ticket 63 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/63-65-disposition-cast-gather, then set tickets 63-65 Status: done.

### Merged

Branch `refactor/63-65-disposition-cast-gather` merged into `main` (local ff-only).
