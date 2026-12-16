# Deepen RehearsalScheduler by splitting terminJournal

Status: ready-for-agent
Blocked by:

Where: `src/RehearsalScheduler.php` — private `terminJournal` (from line 180). Tickets 36 and 52 deepened `apply` / `validierenUndBauen` / `nachbuchung`; the Journal note for Wiederansetzen, Neu, Terminänderung, Bestätigung and Dispositionsdaten still sits in one branching body.

Problem: Probe lifecycle journal text is one Geschäftsregel surface (what gets written for each kind of Termin change), but the branches are unnamed. Adjusting the note for room/day moves or Wiederansetzen means reading the whole method. Continues tickets 36 and 52.

Signal: Understandability (dense journal lifecycle). Heat: `src/RehearsalScheduler.php` — 5 of the last 300 commits. Domain criticality: Journal is the Änderungsprotokoll source. Low risk: named private helpers; public `apply` seam unchanged. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 69 and 71 in one merge unit. See ticket 69 for the full plan text. This merge request delivers the whole of tickets 69, 70 and 71.
