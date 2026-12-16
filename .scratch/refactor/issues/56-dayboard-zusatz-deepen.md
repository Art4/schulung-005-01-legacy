# Deepen DayBoard by splitting Zusatzbestellung collision checks

Status: done
Blocked by:

Where: `src/DayBoard.php` — private `zusatz()` from line 49. Ticket 41 split `apply` into Gast / Zusatz / Mitglied / Aushang; the Zusatzbestellung body still packs person choice, Zeitfenster, open Gast-Absage check, overlap against every Probe's `nummern`, and overlap against other `auxiliary` rows in one method.

Problem: The named Tagesplan ops exist, but Zusatzbestellung remains shallow relative to the collision rules it hides. A change to Gast-Absage vs Probe-overlap vs existing Zusatzbestellung each forces reading the whole method. Continues ticket 41 on the same module.

Signal: Understandability and Domain criticality (Zusatzbestellung / Absage / Tagesplan in Geschäftsregeln) — evidence: `src/DayBoard.php:49`. Low risk: private helpers on an existing transitional module, same pattern as tickets 44–53.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 54 and 55 in one merge unit (same Disposition / Brett read surface; larger merge unit). See ticket 54 for the full plan text (`DispositionList` extract, `BrettBoard` extract, DayBoard `zusatz` deepen). This merge request delivers the whole of tickets 54, 55 and 56.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/54-56-list-brett-dayboard` delivers tickets 54, 55 and 56 together.

Tip: `1c30fe9585134a4fe7396efb7c8f5bc0345fb668` (structure commit; use git rev-parse)

See ticket 54 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/54-56-list-brett-dayboard, then set tickets 54-56 Status: done.

### Merged

Branch `refactor/54-56-list-brett-dayboard` merged into `main` (local ff-only).
