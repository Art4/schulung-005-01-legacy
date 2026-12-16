# Gather nummern and pausen behind one Disposition helpers module

Status: done
Blocked by:

Where: `src/dispo.php` — `nummern()` (from line 71) and `pausen()` (from line 175), plus the short helpers they lean on (`band`, `schnitt`, `aufruf`, `np`). Callers today include `RehearsalGuard`, `DispositionController::tagAction`, and freeze/`festschreiben` paths.

Problem: Person-slot expansion and pause/transition windows are still long procedural functions with short names beside thin wrappers. PHPMD at default limits reports cyclomatic complexity 23 on `nummern` and 14 on `pausen`. Ticket 30 deferred moving them when extracting `pruef`.

Signal: Understandability (PHPMD codesize) and Missing locality (logic that changes with Prüflogik still lives apart from `RehearsalGuard`) — evidence: `src/dispo.php:71`, `:175`. Continues ticket 30.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with ticket 34 in one merge unit (same Disposition / Prüflogik area; helpers feed `RehearsalGuard`).

- **Deepened module:** `DispositionHelpers` in `src/DispositionHelpers.php` — one job: person-slot expansion (`nummern`), day pause warnings (`pausen`), and the short time/call helpers they lean on (`band`, `schnitt`, `aufruf`, `np`).
- **Seam:** the existing procedural functions keep their signatures; each becomes a one-line wrapper to the module. Characterization tests call `nummern` / `pausen` (and the Guard pin via `pruef`).
- **Interface:** public methods on `DispositionHelpers` matching those six functions; callers outside this merge request keep using the wrappers.
- **Locality:** move the bodies out of `src/dispo.php` into the class; leave wrappers in `dispo.php` so `RehearsalGuard`, `DayBoard`, `RehearsalCall`, `mvc.php`, and views need no call-site rewrite in this unit.
- **Tests that survive:** existing Integration pins untouched. New characterization tests for `nummern` / `pausen`; existing `RehearsalGuardTest` remains the Guard pin.
- **Pin:** characterization on temporary SQLite from `src/schema.sql` — at least: (1) `nummern` on a rehearsal with one person slot returns that person window; (2) `pausen` on a quiet day returns `[]`; (3) existing Guard cases still pass before structure moves. Kind: characterization. Equivalence script not chosen: outputs are small lists / messages.
- **What changes and where:** add `src/DispositionHelpers.php`; slim the six functions in `src/dispo.php`; require the class from `src/index.php`; add `tests/Integration/Disposition/DispositionHelpersTest.php`.
- **Slices (shared with 34):** (1) pin helpers + keep Guard pin green; (2) extract `DispositionHelpers` with wrappers; (3) deepen `RehearsalGuard` (ticket 34); (4) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned helper and Guard cases unchanged.
- **Decisions:** Default — transitional class beside `RehearsalGuard` (non-`Theater\`) for the same PHPStan/PHPMD reasons as tickets 30–33. Deliver tickets 35 and 34 in one merge unit. BC promise none → wrappers stay for the procedural edge; no shim beyond that.
- **This merge request:** delivers the whole of tickets 35 and 34.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/34-35-disposition-helpers-guard` delivers tickets 35 and 34 together.

Pin: characterization tests in `tests/Integration/Disposition/DispositionHelpersTest.php` (nummern expands person slot; pausen quiet day; wrappers match helpers). Committed before the extract. Existing `RehearsalGuardTest` stayed green.

Change: `src/DispositionHelpers.php` holds former `band` / `schnitt` / `aufruf` / `nummern` / `np` / `pausen` bodies; those functions in `src/dispo.php` are one-line wrappers; `src/RehearsalGuard.php` splits `assertAllowed` into Bestätigung / Personen / RaumUndUebergaenge private methods.

Checks (Docker): phpunit OK (19 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Review notes: thin wrappers are intentional (same pattern as tickets 30–33); short helper method names keep the procedural seam; one `DispositionHelpers` instance per wrapper call left as-is.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/34-35-disposition-helpers-guard`, then set tickets 34 and 35 `Status: done` and note the merge. Housekeeping 29 stays open (due 2026-12-23).



### Merged

Branch `refactor/34-35-disposition-helpers-guard` merged into `main` (local ff-only).
