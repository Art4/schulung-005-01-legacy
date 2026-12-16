# Deepen RehearsalScheduler by splitting terminJournal

Status: done
Blocked by:

Where: `src/RehearsalScheduler.php` — private `terminJournal` (from line 180). Tickets 36 and 52 deepened `apply` / `validierenUndBauen` / `nachbuchung`; the Journal note for Wiederansetzen, Neu, Terminänderung, Bestätigung and Dispositionsdaten still sits in one branching body.

Problem: Probe lifecycle journal text is one Geschäftsregel surface (what gets written for each kind of Termin change), but the branches are unnamed. Adjusting the note for room/day moves or Wiederansetzen means reading the whole method. Continues tickets 36 and 52.

Signal: Understandability (dense journal lifecycle). Heat: `src/RehearsalScheduler.php` — 5 of the last 300 commits. Domain criticality: Journal is the Änderungsprotokoll source. Low risk: named private helpers; public `apply` seam unchanged. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 69 and 71 in one merge unit. See ticket 69 for the full plan text. This merge request delivers the whole of tickets 69, 70 and 71.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/69-71-freeze-journal-abdeckung` delivers tickets 69, 70 and 71 together.

Tip: `8e2c3b3b7fc93f82b84ab67a1692e1ca605de021` (use `git rev-parse`) — see ticket 69 for pin, change and checks.

### Merged

Branch `refactor/69-71-freeze-journal-abdeckung` merged into `main` (local ff-only).
