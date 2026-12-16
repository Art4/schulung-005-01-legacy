# Deepen CastChange by splitting einzelabdeckung

Status: done
Blocked by:

Where: `src/CastChange.php` — private `einzelabdeckung` (from line 30). Tickets 40 and 57 split `apply` and deepened Stammbesetzung; Einzelabdeckung still packs Probe/Rolle validation, cover clear vs set, Sprachfreigabe, `pruef` and Freigabe in one method.

Problem: Saving an Einzelabdeckung is one Besetzung path, but the steps are unnamed. Changing clear-vs-upsert or when `pruef` runs means reading the whole block. Continues tickets 40 and 57.

Signal: Understandability (dense cover write path). Heat: `src/CastChange.php` — 4 of the last 300 commits. Domain criticality: Einzelabdeckung overrides Stammbesetzung per Probe. Low risk: named private helpers; public `apply` seam unchanged. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 69 and 70 in one merge unit. See ticket 69 for the full plan text. This merge request delivers the whole of tickets 69, 70 and 71.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/69-71-freeze-journal-abdeckung` delivers tickets 69, 70 and 71 together.

Tip: `8e2c3b3b7fc93f82b84ab67a1692e1ca605de021` (use `git rev-parse`) — see ticket 69 for pin, change and checks.

### Merged

Branch `refactor/69-71-freeze-journal-abdeckung` merged into `main` (local ff-only).
