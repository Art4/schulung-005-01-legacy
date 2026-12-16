# Gather Absage and Freigabe behind one Disposition lifecycle module

Status: done
Blocked by:

Where: `src/dispo.php` — `freigabe()` (from line 69) and `raus()` (from line 79). Callers today include `RehearsalScheduler` (Absage, Vormerkung override, journal notes), `RehearsalCall`, `CastChange`, and `DayBoard`.

Problem: Probe cancellation still mutates status, Gast-Holds, Cover and frozen roles as a long procedural function beside thin wrappers for already-extracted modules. Journal freigabe is the shared write for every Disposition / Besetzung change note, yet it lives in the same procedural shell. After tickets 30–41 moved Prüflogik, Termin, Bestellung and Tagesplan behind classes, Absage and Freigabe stayed behind in `dispo.php`.

Signal: Missing locality (Absage / journal writes change with Termin lifecycle but sit apart from `RehearsalScheduler`) and Domain criticality (Absage, Gastfreigabe, Cover / frozen_role in Geschäftsregeln) — evidence: `src/dispo.php:69`, `:79`. Heat: `dispo.php` in 12 of the last 300 commits. Continues the Disposition extract wave (tickets 30–41).

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 43 and 44 in one merge unit (same leftover `dispo.php` / Helpers area; larger merge unit).

- **Deepened module:** `DispositionLifecycle` in `src/DispositionLifecycle.php` — one job: Absage (`raus`) and journal Freigabe (`freigabe`).
- **Seam:** existing procedural `raus` / `freigabe` keep their signatures as one-line wrappers; Scheduler / Call / CastChange / DayBoard keep calling the wrappers.
- **Interface:** public methods `freigabe` and `raus` on `DispositionLifecycle`; no new call-site API beyond the wrappers.
- **Locality:** move the bodies out of `src/dispo.php` into the class; leave wrappers in `dispo.php`.
- **Tests that survive:** existing Integration pins untouched. New characterization for Absage / Freigabe before extract.
- **Pin:** characterization on temporary SQLite from `src/schema.sql` — at least: (1) `raus` sets status `X` and writes a journal note; (2) `freigabe` inserts a journal row; (3) existing Scheduler / Call / CastChange / DayBoard / Helpers / Guard pins stay green before structure moves. Kind: characterization. Equivalence script not chosen: side effects are status + journal rows, fixtures small.
- **What changes and where:** add `src/DispositionLifecycle.php`; slim `raus` / `freigabe` in `src/dispo.php`; require the class from `src/index.php` (or via `dispo.php`); add pin tests under `tests/Integration/Disposition/`.
- **Slices (shared with 43–44):** (1) pin Absage/Freigabe + Kalender/Lookups + keep Helpers pin green; (2) extract `DispositionLifecycle` with wrappers; (3) extract `DispositionSupport` with wrappers (ticket 43); (4) deepen `slotFenster` (ticket 44); (5) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Absage / Freigabe / Helpers cases unchanged; `raus` / `freigabe` bodies live in `DispositionLifecycle`.
- **Decisions:** Default — transitional class beside `DispositionHelpers` (non-`Theater\`) for the same PHPStan/PHPMD reasons as tickets 30–41. Same merge unit as tickets 43 and 44. BC promise none → wrappers stay for the procedural edge.
- **This merge request:** delivers the whole of tickets 42, 43 and 44.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/42-44-disposition-gather-deepen` delivers tickets 42, 43 and 44 together.

Tip: `a8fdaf9d14342d940875feced26b1b8213845784`

Pin: `DispositionLifecyclePinTest` (freigabe journal; raus → status X; kalender/zeitraum/termin/lookups) committed before structure moved. Class pins in `DispositionLifecycleTest` / `DispositionSupportTest`; existing Helpers / Scheduler / Call / CastChange / DayBoard / Guard pins stayed green.

Change: `DispositionLifecycle` holds `freigabe` / `raus`; `DispositionSupport` holds Kalender and Probe/Raum/Person/Sprache lookups; `dispo.php` keeps one-line wrappers; `DispositionHelpers::slotFenster` orchestrates `slotsMitCast` / `slotPersonen` / `bestellFenster` / `slotZeilenAnhaengen`.

Checks (Docker): phpunit OK (29 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. Helpers class complexity at default PHPMD limits rose slightly (method-count effect of the slotFenster split); `slotFenster` itself no longer exceeds method complexity / NPath thresholds.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/42-44-disposition-gather-deepen`, then set tickets 42–44 `Status: done` and note the merge on each. Housekeeping 29 stays open (due 2026-12-23).


### Merged

Branch `refactor/42-44-disposition-gather-deepen` merged into `main` (local ff-only).
