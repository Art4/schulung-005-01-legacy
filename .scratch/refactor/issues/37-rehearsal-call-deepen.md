# Deepen RehearsalCall by splitting the Bestellung operations

Status: done
Blocked by:

Where: `src/RehearsalCall.php` — `apply()` (from line 14), the body gathered in ticket 33 from `DispositionController::aufrufAction`.

Problem: Einsatz, Aufnahme, Nachbestellen and Gruppenausnahme still branch in one method. PHPMD at default limits reports cyclomatic complexity 26 and NPath 1596 on `apply` (thresholds 10 / 200). Publication freeze helpers already sit beside it; the Bestellung path itself is still one dense block.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Bestellung / Veröffentlichung in Geschäftsregeln) — evidence: `src/RehearsalCall.php:14`. Continues ticket 33. Same Disposition hot spot as ticket 36.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 36 and 38 in one merge unit (same Disposition area; larger merge unit).

- **Deepened module:** `RehearsalCall` — same public job (`apply`), implementation split so Einsatz creation and slot mutations (Aufnahme / Nachbestellen / Gruppenausnahme) are named private methods; freeze helpers stay as they are.
- **Seam:** `RehearsalCall::apply(\PDO $db, array $form): int` unchanged; `festschreiben` / `gefroren` public API unchanged for `DayBoard`.
- **Interface:** still those public methods; private methods are internal seams only.
- **Locality:** keep the class in `src/RehearsalCall.php`.
- **Tests that survive:** `tests/Integration/Disposition/RehearsalCallTest.php` and sibling Disposition pins.
- **Pin:** existing characterization tests in `RehearsalCallTest` — einsatz creates person slot; cancelled probe blocked; controller delegate. Kind: characterization (already on main). Equivalence script not chosen.
- **What changes and where:** private methods for (1) Einsatz insert, (2) slot mutate path; `apply` validates probe status, dispatches, then Prüflogik / freeze / journal as today.
- **Slices (shared with 36 and 38):** see ticket 36.
- **Done when:** same Docker checks as ticket 36; Bestellung pin cases unchanged; `apply` is an orchestrator.
- **Decisions:** Default — private methods named after Bestellung ops groups (Einsatz / SlotAendern). Same merge unit as 36 and 38.
- **This merge request:** delivers the whole of tickets 36, 37 and 38.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/36-38-disposition-deepen` delivers tickets 36, 37 and 38 together.

Pin: existing `RehearsalSchedulerTest`, `RehearsalCallTest`, and `DispositionHelpersTest` stayed green before structure moved (19 tests total suite).

Change: `RehearsalScheduler::apply` orchestrates Absagen / ValidierenUndBauen / Persistieren / Nachbuchung; `RehearsalCall::apply` orchestrates Einsatz / SlotAendern; `DispositionHelpers::nummern` / `pausen` orchestrate named private steps.

Checks (Docker): phpunit OK (19 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Review notes: festschreiben remains duplicated on Scheduler and Call (left by plan); no new public types.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/36-38-disposition-deepen`, then set tickets 36–38 `Status: done` and note the merge. Housekeeping 29 stays open (due 2026-12-23).


### Merged

Branch `refactor/36-38-disposition-deepen` merged into `main` (local ff-only).
