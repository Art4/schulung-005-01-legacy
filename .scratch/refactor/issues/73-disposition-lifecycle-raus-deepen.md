# Deepen DispositionLifecycle by splitting raus

Status: ready-for-agent
Blocked by:

Where: `src/DispositionLifecycle.php` — public `raus` (from line 22). Ticket 42 gathered Absage and Freigabe out of `dispo.php`; the Absage body still packs status flip, Gast-Hold inserts, Cover snapshot, frozen_role rows and the journal note in one method.

Problem: Absage is one Termin-lifecycle path (Geschäftsregeln: Absage, Gast-Hold, Cover / frozen_role), but the steps are unnamed. Adjusting Gast-Hold on confirmed Proben or how Cover is frozen means reading the whole block. Continues ticket 42.

Signal: Understandability (dense Absage path). Domain criticality: Absage and Gastfreigabe. Low risk: named private helpers; public `raus` / `freigabe` and procedural wrappers unchanged. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 72 and 74 in one merge unit. See ticket 72 for the full plan text. This merge request delivers the whole of tickets 72, 73 and 74.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/72-74-sprachfreigabe-lifecycle-view` delivers tickets 72, 73 and 74 together.

Tip: `0a42d0335ecb237b3a9af7e133b1a4c4c27150ca` (use `git rev-parse`) — see ticket 72 for pin, change and checks.
