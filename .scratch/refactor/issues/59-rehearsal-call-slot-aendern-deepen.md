# Deepen RehearsalCall by splitting slotAendern

Status: done
Blocked by:

Where: `src/RehearsalCall.php` — private `slotAendern()` from line 133. Ticket 50 deepened `einsatz`; Aufnahme toggle, Ensemble ausnehmen, and Nachbestellen (with freeze/`called` vs `exclusion`) still share one dense private method.

Problem: The named Bestellung insert path is clearer, but slot changes remain shallow relative to the three ops they hide. A change to Aufnahme vs Gruppen-Ausnahme vs Nachbestellen after Aushang each forces reading the whole method. Continues tickets 37 and 50 on the same module.

Signal: Understandability and Domain criticality (Bestellung / Ensemble / Aushang freeze in Geschäftsregeln) — evidence: `src/RehearsalCall.php:133`. Low risk: private helpers on an existing transitional module, same pattern as ticket 50.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 57 and 58 in one merge unit (same Besetzung / Bestellung leftover surface; larger merge unit). See ticket 57 for the full plan text (`CastChange` Stammbesetzung deepen, `BesetzungList` extract, RehearsalCall `slotAendern` deepen). This merge request delivers the whole of tickets 57, 58 and 59.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/57-59-besetzung-call-deepen` delivers tickets 57, 58 and 59 together.

Tip: `40c1342fa135784a212c9f761076e34bb26a2e0e` (structure tip; use git rev-parse)

See ticket 57 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/57-59-besetzung-call-deepen, then set tickets 57-59 Status: done.

### Merged

Branch `refactor/57-59-besetzung-call-deepen` merged into `main` (local ff-only).
