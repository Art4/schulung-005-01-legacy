# Extract Personenübergänge from RehearsalClash into a dedicated module

Status: done
Blocked by:

Where: `src/RehearsalClash.php` — class from line 9; `collectRaumUndUebergaenge` still runs Raumkollision, Originalrequisite and Personenübergänge in one loop. Ticket 48 extracted Clash from Guard; ticket 53 deepened `raumPuffer`; Übergang pairing / minutes / öffentlicher Durchgang (from `assertPersonenUebergaenge` near line 176 through `oeffentlicherDurchgangMinuten`) stay on the same type as room padding.

Problem: Room clash / Requisite and Personenübergänge change on different axes (Raumplan padding vs building / admission gaps). A Übergang rule change still forces reading the whole Clash type. Continues tickets 45, 48 and 53 on the Prüflogik leftover surface.

Signal: Missing locality (Raum vs Übergang in one shallow Clash surface) and Domain criticality (Personenübergänge in Geschäftsregeln). Leverage: every `pruef` path goes through Clash. Low risk: extract a sibling module; Guard / `pruef` keep calling Clash's collect.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 60 and 61 in one merge unit (same Disposition leftover surface; larger merge unit). See ticket 60 for the full plan text (`DispositionList` view-read gather, `DispositionPersonConstraints` extract, `RehearsalTransition` extract). This merge request delivers the whole of tickets 60, 61 and 62.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/60-62-disposition-deepen` delivers tickets 60, 61 and 62 together.

Tip: `35f4dd19b0554cbf04ceaac2e7c981cc4c7fe03f` (structure tip; use git rev-parse)

See ticket 60 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/60-62-disposition-deepen, then set tickets 60-62 Status: done.

### Merged

Branch `refactor/60-62-disposition-deepen` merged into `main` (local ff-only).
