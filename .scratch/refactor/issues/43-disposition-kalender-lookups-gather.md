# Gather Kalender and Disposition lookups behind one support module

Status: done
Blocked by:

Where: `src/dispo.php` — `z()`, `datum()`, `kalender()`, `zeitraum()` (from line 3), plus `raum()`, `termin()`, `sprache()`, `personName()` (from line 37). Callers span `index.php` dispatch, `RehearsalScheduler`, `RehearsalGuard`, `DispositionHelpers`, `CastChange`, `DayBoard`, and views.

Problem: Date/time validation and entity lookups are still short procedural functions with opaque names in the same file as thin wrappers around extracted modules. Changing Kalender defaults or Probe-lookup errors means editing the leftover shell rather than one support module. Tickets 30–41 left these helpers behind when moving the denser Prüflogik and Termin paths.

Signal: Missing locality (Kalender and Probe/Raum/Person lookups change with Disposition flows but live apart from the modules that call them) and leverage (called from routing, Scheduler, Guard, Helpers, Casting, Tagesplan) — evidence: `src/dispo.php:3`–`:77`. Heat: `dispo.php` / `index.php` among the hottest PHP files in the last 300 commits. Continues tickets 30–41.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 42 and 44 in one merge unit (same leftover `dispo.php` / Helpers area; larger merge unit).

- **Deepened module:** `DispositionSupport` in `src/DispositionSupport.php` — one job: Kalender / Zeit (`z`, `datum`, `kalender`, `zeitraum`) and Probe/Raum/Person/Sprache lookups (`raum`, `termin`, `sprache`, `personName`).
- **Seam:** existing procedural functions keep their signatures as one-line wrappers; `index.php`, Scheduler, Guard, Helpers, Casting, views keep calling the wrappers.
- **Interface:** public methods on `DispositionSupport` matching those eight functions.
- **Locality:** move the bodies out of `src/dispo.php` into the class; leave wrappers in `dispo.php`.
- **Tests that survive:** existing Integration pins untouched. New characterization for Kalender / Lookups before extract.
- **Pin:** characterization on temporary SQLite — at least: (1) `kalender` keeps a valid day and falls back for garbage; (2) `zeitraum` rejects equal start/end; (3) `termin` loads a known Probe and throws when missing; (4) wrapper match for `sprache` / `personName` where fixtures allow. Kind: characterization. Equivalence script not chosen: small return values / exceptions.
- **What changes and where:** add `src/DispositionSupport.php`; slim the eight functions in `src/dispo.php`; require the class; pin tests shared with ticket 42.
- **Slices (shared with 42 and 44):** see ticket 42.
- **Done when:** same Docker checks as ticket 42; Kalender / Lookup pin cases unchanged; bodies live in `DispositionSupport`.
- **Decisions:** Default — separate `DispositionSupport` from `DispositionLifecycle` (Kalender/lookups vs Absage/journal). Same merge unit as 42 and 44. BC promise none → wrappers stay.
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
