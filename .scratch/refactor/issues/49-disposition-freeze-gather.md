# Gather festschreiben behind one Disposition freeze module

Status: done
Blocked by:

Where: duplicated freeze of Ensemble-Aufrufe — private `gefroren` / `festschreiben` on `RehearsalScheduler` (`src/RehearsalScheduler.php:151`–`:170`) and public `gefroren` / `festschreiben` on `RehearsalCall` (`src/RehearsalCall.php:94`–`:113`). `DayBoard::aushang` calls `RehearsalCall::festschreiben`. Both copies insert into `called` for troupe slots then `frozen`.

Problem: The same publication-freeze rule was left in two modules when tickets 36 and 37 extracted Termin and Bestellung. A change to when Ensemble calls are written must be edited twice; `DayBoard` depends on Call’s public surface for a job that is not Bestellung. Bugs hide in whether Scheduler’s private copy and Call’s public copy stay identical.

Signal: Missing locality (what changes together lives apart) and High leverage (Scheduler nachbuchung, Call apply, DayBoard aushang) — evidence: the two method pairs above; `src/DayBoard.php:113`–`:116`.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 48 and 50 in one merge unit (same Disposition leftover surface; larger merge unit). See ticket 48 for the full plan text (RehearsalClash extract, DispositionFreeze gather, RehearsalCall einsatz deepen). This merge request delivers the whole of tickets 48, 49 and 50.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/48-50-disposition-deepen-gather` delivers tickets 48, 49 and 50 together.

Tip: `8dde489eb1c4c65be454d91ed87d31979feec1ca` (branch tip; use git rev-parse)

See ticket 48 for pin, change and checks. Merge after Driver approval: `git checkout main && git merge --ff-only refactor/48-50-disposition-deepen-gather`, then set tickets 48–50 `Status: done`.



### Merged

Branch `refactor/48-50-disposition-deepen-gather` merged into `main` (local ff-only).
