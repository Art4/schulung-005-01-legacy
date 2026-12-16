# Gather band and schnitt behind DispositionSupport

Status: done
Blocked by:

Where: `src/DispositionHelpers.php` — public `band` and `schnitt` (from line 16); procedural wrappers in `src/dispo.php`. Ticket 43 gathered Kalender / Zeit (`z`, `zeitraum`) and entity lookups into `DispositionSupport`; ticket 44 deepened Helpers’ `slotFenster` / `nummern` path. Minute-window math (`band` / `schnitt`) still sits on the person-slot expansion module.

Problem: Time-window primitives change with Kalender and overlap rules, but they live beside deep `nummern` / `aufruf` code. A reader looking for day–minute bands or interval overlap opens Helpers instead of Support. What changes together with `z` / `zeitraum` lives apart. Continues tickets 43–46.

Signal: Missing locality (band/schnitt with Support’s time helpers vs Helpers’ Bestellung expansion) and leverage (`band` / `schnitt` called from Guard, Clash, Transition, PersonConstraints, Pausen, DayBoard). Heat: `DispositionHelpers` / `dispo.php` among recent Disposition changers. Low risk: move the two methods; wrappers and callers stay.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 63 and 65 in one merge unit (same leftover Disposition / Casting surface; larger merge unit). See ticket 63 for the full plan text. This merge request delivers the whole of tickets 63, 64 and 65.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/63-65-disposition-cast-gather` delivers tickets 63, 64 and 65 together.

Tip: `3f621156755f1d9254699bad878b48a73c30563f` (structure tip; use git rev-parse)

See ticket 63 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/63-65-disposition-cast-gather, then set tickets 63-65 Status: done.

### Merged

Branch `refactor/63-65-disposition-cast-gather` merged into `main` (local ff-only).
