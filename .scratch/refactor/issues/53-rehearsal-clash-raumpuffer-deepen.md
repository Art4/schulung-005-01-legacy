# Deepen RehearsalClash by splitting raumPuffer

Status: done
Blocked by:

Where: `src/RehearsalClash.php` — `raumPuffer()` from line 95, the setup/fog padding helper left after tickets 45 and 48 moved room clash into this module.

Problem: Kind-based padding, studio/fog `np` offsets and same-production shared-setup reductions still sit in one dense private method. PHPMD at default codesize limits reports cyclomatic complexity 12 on `raumPuffer` (threshold 10). Ticket 48 extracted the class; this body is still shallow relative to the Raumplan padding rules it hides.

Signal: Tooling pressure (PHPMD CyclomaticComplexity at default limits) and Domain criticality (Raumbelegung / Aufbau-Puffer in Geschäftsregeln) — evidence: `src/RehearsalClash.php:95`. Continues tickets 45 and 48.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 51 and 52 in one merge unit (same leftover Disposition / HTTP surface; larger merge unit). See ticket 51 for the full plan text (AppFront extract, Scheduler body deepen, Clash raumPuffer deepen). This merge request delivers the whole of tickets 51, 52 and 53.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` delivers tickets 51, 52 and 53 together.

Tip: `d3d91c21f246d880533c3e8c748d6a853fc0c967` (branch tip; use git rev-parse)

See ticket 51 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/51-53-dispatch-scheduler-clash-deepen, then set tickets 51-53 Status: done.


### Merged

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` merged into `main` (local ff-only).
