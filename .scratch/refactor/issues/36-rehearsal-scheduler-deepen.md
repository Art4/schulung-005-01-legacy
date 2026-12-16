# Deepen RehearsalScheduler by splitting the Termin lifecycle

Status: done
Blocked by:

Where: `src/RehearsalScheduler.php` — `apply()` (from line 14), the body gathered in ticket 31 from `DispositionController::terminAction`.

Problem: Absagen, Wiederansetzen, Vormerken/Bestätigen and journal/publication side effects still sit in one method. PHPMD at default limits reports cyclomatic complexity 33 and NPath well above 200 on `apply` (thresholds 10 / 200). The extract moved the seam; the module is still shallow relative to the Termin rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Termin lifecycle / Bestätigung in Geschäftsregeln) — evidence: `src/RehearsalScheduler.php:14`. Continues ticket 31. Hot spot behind `src/mvc.php` in recent history.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 37 and 38 in one merge unit (same Disposition area; larger merge unit).

- **Deepened module:** `RehearsalScheduler` — same public job (`apply`), implementation split so Absagen, field validation/payload, persist, Prüflogik/journal, and publication freeze are named private methods instead of one dense `apply` body.
- **Seam:** `RehearsalScheduler::apply(\PDO $db, array $form): int` unchanged; controller delegate unchanged.
- **Interface:** still one public method; private methods are internal seams only.
- **Locality:** keep the class in `src/RehearsalScheduler.php`; leave `festschreiben`/`gefroren`/`wahl` as private helpers on this class (no gather of freeze into a new type in this unit).
- **Tests that survive:** `tests/Integration/Disposition/RehearsalSchedulerTest.php` (and sibling Disposition pins). No rewrite of the Termin pin.
- **Pin:** existing characterization tests in `RehearsalSchedulerTest` — buchen creates confirmed; empty title rejected; controller delegate. Kind: characterization (already on main). Equivalence script not chosen: seam returns ids / throws, fixtures small.
- **What changes and where:** private methods on `RehearsalScheduler` for (1) Absagen, (2) validate and build rehearsal row, (3) insert/update, (4) run Prüflogik and journal notes after save; `apply` only orchestrates.
- **Slices (shared with 37–38):** (1) confirm existing pins green; (2) deepen Scheduler; (3) deepen Call; (4) deepen Helpers; (5) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Termin / Bestellung / helper cases unchanged; `apply` is an orchestrator (complexity no longer concentrated in one method body).
- **Decisions:** Default — private methods named after Termin lifecycle steps (Absagen / ValidierenUndBauen / Persistieren / Nachbuchung), not one extract-per-branch for length alone. Same merge unit as tickets 37 and 38. BC promise none → public seam unchanged.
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
