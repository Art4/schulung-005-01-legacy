# Gather Zusatzbestellung and Ensemble reads behind DispositionList

Status: done
Blocked by:

Where: `src/dispo-view.php` — lines 135 and 146. After ticket 54 moved Proben / Termin / lookups / Slots / Holds / Pausen into `DispositionList::load`, the same screen still runs two live SQL queries in the template: Zusatzbestellung rows for the day (`auxiliary` join `person`) and Ensemble members (`member` join `person` for troupe 1).

Problem: The Disposition list view model is almost complete, but day-board read data for Zusatzbestellung and Ensemble still lives in the HTML template. A change to which Zusatzbestellungen or Ensemble names the screen shows forces editing the view instead of the named load module. What changes together with the Disposition list still lives partly apart from it. Continues ticket 54.

Signal: Missing locality (list queries left in the template after the gather) and Heat — `dispo-view.php` appears in 8 of the last 300 commits. Domain criticality: the Disposition screen is the main Proben overview. Low risk: extend `DispositionList::load` and pass arrays into the view.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 61 and 62 in one merge unit (same Disposition leftover surface; larger merge unit).

- **Deepened modules:** (1) `DispositionList` — same public job (`load`); add Zusatzbestellung rows and Ensemble names formerly queried in `dispo-view.php` (lines 135 and 146). (2) `DispositionPersonConstraints` in `src/DispositionPersonConstraints.php` — one job: open Gast-Absage and Auxiliary overlap formerly private on both `RehearsalGuard` and `DayBoard`; both call through it. (3) `RehearsalTransition` in `src/RehearsalTransition.php` — one job: Personenübergänge formerly private on `RehearsalClash` (`assertPersonenUebergaenge` through `oeffentlicherDurchgangMinuten`); Clash keeps Raumkollision / Originalrequisite / collect loop and delegates Übergang checks.
- **Seam:** `DispositionList::load`; `pruef` / `RehearsalGuard::assertAllowed` and `DayBoard::apply` for constraints; `RehearsalClash::collectRaumUndUebergaenge` for transitions. Observable HTTP and SQL outcomes unchanged.
- **Interface:** List `load` gains `auxiliaries` and `ensemble` keys; Constraints exposes overlap asserts used by Guard and DayBoard (optional `exceptRehearsal` for Guard’s guest_hold filter); Transition exposes the Übergang assert Clash calls; Clash public collect stays.
- **Locality:** Constraints beside Guard / DayBoard; Transition beside Clash; List stays the Disposition read module; `dispo-view.php` only renders; `index.php` / requires updated.
- **Tests that survive:** `DispositionListTest`, `DayBoardTest`, `RehearsalGuardTest` (incl. room-clash pin). New class pins for Constraints and Transition. List test gains auxiliary / ensemble coverage.
- **Pin:** existing List / DayBoard / Guard characterization — run green before structure moves. Add before moves: (1) List load on a day with an `auxiliary` row and a `member` still returns today’s keys without those queries living only in the view characterization via List after gather; for the pin commit, Guard room-clash and DayBoard mitglied / aushang stay green. Kind: characterization. Equivalence script not chosen: exceptions / small DB side effects.
- **What changes and where:** extend `DispositionList::load` + `dispo-view.php`; add `DispositionPersonConstraints` and replace Guard / DayBoard copies; add `RehearsalTransition` and slim Clash; update `index.php` requires and tests.
- **Slices:** (1) pin — existing List / DayBoard / Guard green; (2) gather List view reads + List tests; (3) gather PersonConstraints + Guard/DayBoard delegates + Constraints test; (4) extract RehearsalTransition + Clash delegate + Transition test; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; `dispo-view.php` no longer holds the auxiliary / ensemble SQL; Guard and DayBoard no longer duplicate Gast/Auxiliary bodies; Clash no longer holds Übergang pairing / minutes helpers.
- **Decisions:** module names `DispositionPersonConstraints` and `RehearsalTransition` (default; English class names like Clash/Guard). No ADR-bar question. Principles: larger merge unit for one leftover Disposition surface; Strangler via sibling transitional modules.
- **This merge request:** whole of tickets 60, 61 and 62.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/60-62-disposition-deepen` delivers tickets 60, 61 and 62 together.

Tip: `35f4dd19b0554cbf04ceaac2e7c981cc4c7fe03f` (structure tip; use git rev-parse)

Pin: DispositionListTest / DayBoardTest / RehearsalGuardTest green before structure moved; new DispositionPersonConstraintsTest and RehearsalTransitionTest at the new seams; List test extended for auxiliaries / ensemble.

Change: DispositionList load + slim dispo-view; DispositionPersonConstraints + Guard/DayBoard delegates; RehearsalTransition + Clash delegate.

Checks (Docker): phpunit OK (54 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. PHPMD codesize at default limits clean on Clash / Guard / DayBoard / List / Constraints / Transition.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/60-62-disposition-deepen`, then set tickets 60–62 `Status: done`. Housekeeping 29 stays open (due 2026-12-23).

### Merged

Branch `refactor/60-62-disposition-deepen` merged into `main` (local ff-only).
