# Deepen DispositionController behind a thinner HTTP edge

Status: done
Blocked by: 30

Where: `src/mvc.php` — class `DispositionController` (`terminAction`, `aufrufAction`, `tagAction`, `listeAction`).

Problem: The controller owns booking orchestration, validation, SQL updates and view wiring in one class. PHPMD at default limits reports overall class complexity 91 (threshold 50); `terminAction` alone is cyclomatic complexity 33. HTTP and disposition rules stay tangled, so safe change needs the whole class in mind.

Signal: Understandability (PHPMD ExcessiveClassComplexity / high method complexity) and Low leverage of the controller surface — evidence: `src/mvc.php:3`, `terminAction` at line 36, PHPMD codesize at default limits. Stronger once ticket 30 has pulled Prüflogik behind a module.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **Deepened module:** `RehearsalScheduler` in `src/RehearsalScheduler.php` — one job: run the Termin lifecycle that lived in `DispositionController::terminAction` (Vormerkung/Bestätigung/Absage/Wiederansetzen, persistence, Prüflogik call, Journal notes, publication freeze).
- **Seam:** `RehearsalScheduler::apply(\PDO $db, array $form): int` — same inputs/outputs as `terminAction($a)`.
- **Interface:** that one public method; person/prop selection used only by this path is private on the module. `wahl` on the controller stays for `aufrufAction` / `tagAction`.
- **Locality:** move the body of `terminAction` into the class; leave `terminAction` as a one-line delegate. Leave `listeAction`, `aufrufAction`, `tagAction`, `festschreiben`, `gefroren` on the controller for this merge request (terminAction is the cyclomatic hot spot).
- **Tests that survive:** none today on this path. New characterization tests at the seam (via the controller delegate after extract, and directly on the scheduler).
- **Pin:** characterization tests on a temporary SQLite DB loaded from `src/schema.sql` — at least: (1) `op=buchen` with valid title/room/production creates a Vormerkung and returns its id; (2) empty title throws the existing validation message. Kind: characterization. Equivalence script not chosen: seam returns an id / throws, fixtures small enough for direct asserts.
- **What changes and where:** add `src/RehearsalScheduler.php`; slim `terminAction` in `src/mvc.php`; require the new class from `src/index.php`; add `tests/Integration/Disposition/RehearsalSchedulerTest.php`.
- **Slices:** (1) pin against `terminAction` as it stands; (2) extract into `RehearsalScheduler` with controller delegate; (3) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Termin cases unchanged.
- **Decisions:** Default — place the module beside `RehearsalGuard` / `RaumplanService` (non-`Theater\` transitional class) so PHPStan level 10 and PHPMD on `src/Theater` stay green without typing the whole procedural helper graph in this merge request. Only `terminAction` moves now; further thinning of `aufrufAction` / `tagAction` is a later ticket if still needed.
- **This merge request:** delivers the whole ticket, and ticket 32 in the same branch (larger merge unit: two independent extracts, same pattern).

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Branch `refactor/31-32-disposition-cast-deepen` delivers the whole ticket (and ticket 32).

Pin: characterization tests in `tests/Integration/Disposition/RehearsalSchedulerTest.php` (buchen → confirmed; empty title rejected; controller delegate). Committed before the extract.

Change: `src/RehearsalScheduler.php` holds the former `terminAction` body; `DispositionController::terminAction` is a one-line delegate; `src/index.php` requires the new class. `aufrufAction` / `tagAction` / `listeAction` stay on the controller.

Checks (Docker): phpunit OK (10 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Review notes: duplicated `festschreiben` / `gefroren` remain on the controller for `aufrufAction` / `tagAction` (left for a later thin); one-line controller delegates are intentional.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/31-32-disposition-cast-deepen`, then set tickets 31 and 32 `Status: done` and note the merge on both.


### Merged

Branch `refactor/31-32-disposition-cast-deepen` merged into `main` (local ff-only).
