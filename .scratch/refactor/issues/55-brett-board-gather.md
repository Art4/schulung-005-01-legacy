# Gather Schwarzes Brett loading behind one board module

Status: done
Blocked by:

Where: `src/brett.php` — the whole script. `AppFront::brett` only `require`s it; the file opens its own `SQLite3` connection, runs the Aushang / Nachtrag query, computes status labels (Vorschau, Nachtrag · Neu / Geändert / Abgesagt), loads Bestellung names per Probe, and emits HTML. Hot spot: `brett.php` in 9 of the last 200 commits; also pulled through the new `AppFront` path.

Problem: Query, Nachtrag status rules and markup share one procedural script with a second database client beside the app's PDO helpers. A rule change for how published vs live Proben are labelled, or which Bestellungen show on the Brett, cannot be tested or read without the HTML. The front controller already treats Brett as a route; the board logic has no module seam.

Signal: Understandability (SQL + status rules + view in one file) and Domain criticality (Schwarzes Brett / Aushang / Nachtrag in the Tagesplan journey). Evidence: `src/brett.php` from line 1; called from `src/AppFront.php` `brett()`.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 54 and 56 in one merge unit (same Disposition / Brett read surface; larger merge unit). See ticket 54 for the full plan text (`DispositionList` extract, `BrettBoard` extract, DayBoard `zusatz` deepen). This merge request delivers the whole of tickets 54, 55 and 56.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/54-56-list-brett-dayboard` delivers tickets 54, 55 and 56 together.

Tip: `1c30fe9585134a4fe7396efb7c8f5bc0345fb668` (structure commit; use git rev-parse)

See ticket 54 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/54-56-list-brett-dayboard, then set tickets 54-56 Status: done.

### Merged

Branch `refactor/54-56-list-brett-dayboard` merged into `main` (local ff-only).
