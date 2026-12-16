# Extract Personenübergänge from RehearsalClash into a dedicated module

Status: ready-for-agent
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
