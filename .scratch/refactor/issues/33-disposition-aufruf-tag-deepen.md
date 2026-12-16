# Deepen DispositionController Bestellung and Tagesplan behind thinner modules

Status: done
Blocked by:

Where: `src/mvc.php` — `DispositionController::aufrufAction` (from line 53), `tagAction` (from line 135), plus `festschreiben` / `gefroren` still on the controller after ticket 31 moved only `terminAction`.

Problem: Slot Bestellung (Einsatz, Aufnahme, Nachbestellen, Gruppenausnahme) and day-level ops (Aushang, Zusatz, Gast, Mitglied) still live in the HTTP controller with publication freeze helpers. PHPMD at default limits reports overall class complexity 59 (threshold 50); `aufrufAction` alone is cyclomatic complexity 26. Ticket 31 left this surface for a later thin.

Signal: Understandability (PHPMD ExcessiveClassComplexity / high method complexity) and Domain criticality (Bestellung / Tagesplan / Veröffentlichung in Geschäftsregeln) — evidence: `src/mvc.php:3`, `aufrufAction` at line 53, `tagAction` at line 135; hot spot in recent history. Continues work started in ticket 31.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **Deepened modules:** (1) `RehearsalCall` in `src/RehearsalCall.php` — one job: run slot Bestellung that lived in `DispositionController::aufrufAction` (Einsatz, Aufnahme, Nachbestellen, Gruppenausnahme) plus publication freeze helpers `festschreiben` / `gefroren` used on that path. (2) `DayBoard` in `src/DayBoard.php` — one job: run day-level ops that lived in `tagAction` (Gast, Zusatz, Mitglied, Aushang).
- **Seam:** `RehearsalCall::apply(\PDO $db, array $form): int` — same inputs/outputs as `aufrufAction($a)`. `DayBoard::apply(\PDO $db, array $form): int` — same as `tagAction($a)`. Freeze helpers become public methods on `RehearsalCall` so `DayBoard` can freeze on Aushang without keeping them on the controller.
- **Interface:** those public methods; person/role selection (`wahl`) becomes private on each module (same checks as today).
- **Locality:** move each action body into its class; leave one-line delegates on `DispositionController`. Leave `listeAction` / `terminAction` / `wahl` on the controller for this merge request (`wahl` stays for any leftover caller; modules use their own private copy).
- **Tests that survive:** existing Termin / Guard / Cast pins untouched. New characterization tests at both seams.
- **Pin:** characterization tests on temporary SQLite from `src/schema.sql` — at least: (1) `op=einsatz` with a valid person creates a slot and returns the rehearsal id; (2) `op=aushang` publishes a confirmed day and returns 0; (3) controller delegates match the modules. Kind: characterization. Equivalence script not chosen: seams return ids / throw, fixtures small enough for direct asserts.
- **What changes and where:** add `src/RehearsalCall.php`, `src/DayBoard.php`; slim `aufrufAction` / `tagAction` / remove or delegate `festschreiben` / `gefroren` in `src/mvc.php`; require new classes from `src/index.php`; add `tests/Integration/Disposition/RehearsalCallTest.php` and `DayBoardTest.php`.
- **Slices:** (1) pin against `aufrufAction` / `tagAction` as they stand; (2) extract `RehearsalCall` with controller delegate; (3) extract `DayBoard` with controller delegate; (4) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Bestellung / Tagesplan cases unchanged.
- **Decisions:** Default — transitional classes beside `RehearsalScheduler` / `RehearsalGuard` (non-`Theater\`) for the same PHPStan/PHPMD reasons as tickets 30–32. Deliver both extracts in one merge unit (ticket 33 alone; 34–35 stay for later runs).
- **This merge request:** delivers the whole ticket (both modules + pins + wrappers).

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/33-disposition-aufruf-tag-deepen` delivers the whole ticket, and files Investigation tickets 34–35 on the same branch for later runs.

Pin: characterization tests in `tests/Integration/Disposition/RehearsalCallTest.php` and `DayBoardTest.php` (einsatz; cancelled probe blocked; aushang; mitglied; controller delegates). Committed before the extract.

Change: `src/RehearsalCall.php` holds former `aufrufAction` plus `festschreiben` / `gefroren`; `src/DayBoard.php` holds former `tagAction`; controller methods are one-line delegates; `src/index.php` requires the new classes. `listeAction` / `wahl` stay on the controller.

Checks (Docker): phpunit OK (16 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Review notes: duplicated private `wahl` on both modules left for a later gather; one-line controller delegates are intentional (same pattern as tickets 30–32).

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/33-disposition-aufruf-tag-deepen`, then set ticket 33 `Status: done` and note the merge. Tickets 34 and 35 stay open.

### Merged

Branch `refactor/33-disposition-aufruf-tag-deepen` merged into `main` (local ff-only).
