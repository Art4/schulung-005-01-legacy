# Deepen RehearsalScheduler by splitting validierenUndBauen and nachbuchung

Status: done
Blocked by:

Where: `src/RehearsalScheduler.php` — `validierenUndBauen()` from line 51 and `nachbuchung()` from line 110, the dense bodies left after ticket 36 split the Termin lifecycle into named private methods.

Problem: Field validation, status choice and row assembly still share one method; Vormerkung override, journal notes, publication freeze and Dispositionsfreigabe notes share another. PHPMD at default codesize limits reports cyclomatic complexity 14 / NPath 210 on `validierenUndBauen` and cyclomatic complexity 13 on `nachbuchung` (thresholds 10 / 200). Ticket 36 named the top-level lifecycle split; these bodies are still shallow relative to the Termin rules they hide.

Signal: Tooling pressure (PHPMD CyclomaticComplexity / NPathComplexity at default limits) and Domain criticality (Termin lifecycle / Bestätigung in Geschäftsregeln) — evidence: `src/RehearsalScheduler.php:51`, `:110`. Continues ticket 36.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 51 and 53 in one merge unit (same leftover Disposition / HTTP surface; larger merge unit). See ticket 51 for the full plan text (AppFront extract, Scheduler body deepen, Clash raumPuffer deepen). This merge request delivers the whole of tickets 51, 52 and 53.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` delivers tickets 51, 52 and 53 together.

Tip: `d3d91c21f246d880533c3e8c748d6a853fc0c967` (branch tip; use git rev-parse)

See ticket 51 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/51-53-dispatch-scheduler-clash-deepen, then set tickets 51-53 Status: done.


### Merged

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` merged into `main` (local ff-only).
