# Deepen dispo-view by splitting section partials

Status: done
Blocked by:

Where: `src/dispo-view.php` (145 lines) — one template for Probenliste/Aushang, Termin form, Bestellungen, Gastabsagen, Zusatzbestellung and Ensemble. Loaded from `DispositionController::listeAction` via `require`.

Problem: Disposition screen markup that changes together (list vs Termin vs Bestellung vs day-level forms) lives in one file. Recent list/publication work already touched this template repeatedly; editing Bestellungen markup means scrolling past Termin and Aushang. Heat is the highest among application sources.

Signal: Understandability (monolithic view). Heat: `src/dispo-view.php` — 11 of the last 300 commits (top hot spot). Low risk: named partials under `src/` (or a views folder beside it); HTML output must stay byte-for-byte identical. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 72 and 73 in one merge unit. See ticket 72 for the full plan text. This merge request delivers the whole of tickets 72, 73 and 74. HTML output must stay exactly the same.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/72-74-sprachfreigabe-lifecycle-view` delivers tickets 72, 73 and 74 together.

Tip: `c88385f0bd265a1a2f30e9dcf7d45ce03258c9e5` (use `git rev-parse`) — see ticket 72 for pin, change and checks.

### Merged

Branch `refactor/72-74-sprachfreigabe-lifecycle-view` merged into `main` (local ff-only).
