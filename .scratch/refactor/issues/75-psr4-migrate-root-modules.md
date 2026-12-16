# Migrate root-level domain modules into Theater\ PSR-4

Status: done

Search words: PSR-4 Theater namespace migrate root modules

Where: One-class-per-file modules still sitting at `src/*.php` without a namespace — `AppFront`, `BesetzungList`, `BrettBoard`, `CastChange`, `CastRoleOrm` (`Rolle` / `MiniOrm`), `DayBoard`, all `Disposition*`, all `Rehearsal*`, plus `Response` in `http.php` and `DispoFehler` in `db.php`. Composer already maps `Theater\\` → `src/Theater/`; only `Theater\Http\Request` lives there today. Controllers and multi-class scripts (`mvc.php`, `casting.php`, `modern.php`) and browser-facing templates (`dispo-view*.php`, `brett.php`, …) stay put in this ticket.

Problem: Domain modules are still loaded by hand-written `require_once` from `index.php` / `dispo.php` instead of the PSR-4 map. Ticket 04 only proved the autoloader with `Request`. Later gather/deepen tickets left classes transitional beside the scripts on purpose so PHPStan level 10 and PHPMD on `src/Theater` stayed green without typing the procedural helper graph. The app cannot finish the PSR-4 move until those modules sit under `Theater\` and the static checks that already cover that tree stay green.

Signal: Understandability / missing locality relative to the PSR-4 goal — evidence: `composer.json` maps `Theater\\` → `src/Theater/`; `src/index.php` still `require_once`s ~15 class files; ticket 04 and ticket 30 comments state the full move was deferred. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same.

Continues: ticket 04 (PSR-4 proof). Names earlier deferrals in tickets 30–74.

## Comments

<!-- continuous-refactoring:comment -->
Plan

- **Deepened module:** Each listed root-level class becomes a PSR-4 class under `Theater\` (same public methods and behaviour). The one job of this move is autoloading by convention; no domain logic change.
- **Seam:** Public constructors and methods of the migrated classes; HTTP routes and script paths (`index.php`, `dispo-view*.php`, `brett.php`, `casting.php`, `mvc.php`, `modern.php`) stay as today.
- **Interface:** Unchanged method signatures; FQCNs gain a namespace (`Theater\Disposition\DispositionWahl`, …). Call sites get `use` imports. Procedural wrappers in `dispo.php` stay as thin delegates.
- **Locality:** Domain modules move with their tests’ imports. Browser entry/template scripts and multi-class controller files stay at `src/` for a follow-up. `CastRoleOrm.php` splits into `Rolle.php` and `MiniOrm.php` under `Theater\Casting\` (PSR-4 one-class-per-file).
- **Tests that survive:** All existing Integration characterization tests for these modules; update `use` / `require_once` / `CoversClass` to the new FQCNs. New thin unit/integration coverage where the Theater coverage floor would otherwise drop (especially `RehearsalClash`, `Rolle`, `MiniOrm`, `Response`, `DispoFehler`).
- **Pin:** Existing Integration suite for the migrated modules (named tests under `tests/Integration/{Disposition,Casting,Http}/`). Kind: characterization. Equivalence script not chosen: many exception/DB side effects; suite already pins behaviour.
- **What changes and where:**
  1. `phpstan.neon` gains `scanFiles` for procedural helpers (`db.php`, `dispo.php`, `view.php`, `http.php` leftover, `mvc.php`, `casting.php`, `modern.php`) so Theater modules that call `q` / `one` / … analyse cleanly.
  2. Move classes into:
     - `Theater\DispoFehler`
     - `Theater\Http\{Response, AppFront}`
     - `Theater\Disposition\{DispositionSupport, DispositionLifecycle, DispositionHelpers, DispositionList, DispositionFreeze, DispositionPausen, DispositionWahl, DispositionPersonConstraints}`
     - `Theater\Rehearsal\{RehearsalGuard, RehearsalClash, RehearsalTransition, RehearsalScheduler, RehearsalCall}`
     - `Theater\Casting\{CastChange, Rolle, MiniOrm, BesetzungList}`
     - `Theater\Board\{DayBoard, BrettBoard}`
  3. Drop `require_once` of those class files from `index.php` / inter-module requires; add `use` at call sites (including `dispo.php`, controllers, tests).
  4. Fix PHPStan level 10 and PHPMD on the migrated tree without changing observable behaviour; keep Theater coverage floor (≥ `.coverage-floor`).
- **Slices:** (1) pin — run existing Integration suite green on main tip. (2) phpstan `scanFiles`. (3) migrate `DispoFehler` + `Response` + update call sites. (4) migrate Disposition\* cluster. (5) migrate Rehearsal\* cluster. (6) migrate Casting + Board + AppFront; split CastRoleOrm. (7) remove obsolete root class files and index requires; dump-autoload; phpstan/phpmd/coverage green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; `class_exists` for each migrated FQCN via Composer autoload; no `require_once` of the migrated class files from `index.php`; browser paths unchanged.
- **Decisions:** Default — domain subnamespaces under `Theater\` (matches `Theater\Http\Request`), not a flat `Theater\` root. Default — leave `DispositionController` / `BesetzungController` / `modern.php` classes for a follow-up so entry scripts stay reviewable. Default — `scanFiles` for procedural helpers rather than rewriting them in this unit. BC promise none → public PHP names change with the move; HTTP URLs and HTML/SQL outcomes stay identical. Principle weighed: Strangler Fig — modules move behind the existing autoload map; technique: move + update imports.
- **This merge request:** delivers **part** — `Response` + `DispoFehler` (+ phpstan `scanFiles`). Remaining root-level domain modules stay for follow-up parts (coverage floor).

<!-- continuous-refactoring:comment -->
### Prepared for Driver (local, no forge) — part 1

Branch `refactor/75-psr4-migrate-root-modules` delivers **part** of ticket 75: migrate `Response` and `DispoFehler` into `Theater\` under the existing PSR-4 map.

**What this part holds:**
- `Theater\Http\Response` (`src/Theater/Http/Response.php`); `src/http.php` is a stub pointer
- `Theater\DispoFehler` (`src/Theater/DispoFehler.php`); removed from `src/db.php`
- Call sites and tests updated with `use` imports; unit tests for both types
- `phpstan.neon` `scanFiles` for procedural helpers (`db.php`, `dispo.php`, `view.php`, `mvc.php`, `casting.php`, `modern.php`) so later Theater modules can analyse against them
- Browser paths / HTTP behaviour unchanged

**Why only this part:** Moving the remaining root-level domain modules into `src/Theater/` pulls them under the Theater coverage floor (100%). Existing Integration characterization does not yet cover those modules at 100% line coverage; bringing them in would lower the floor. Follow-up parts migrate further clusters once coverage (or scoped pins) allow.

**Checks (Docker):** phpunit OK (76 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%.

**Review:** Spec matches this part of the plan; no Standards findings.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-migrate-root-modules`. Ticket stays open for remaining modules.


### Merged part 1

Branch `refactor/75-psr4-migrate-root-modules` merged into `main` (local ff-only). Response + DispoFehler under Theater\\; remainder still open.

<!-- continuous-refactoring:comment -->
### Prepared for Driver (local, no forge) — part 2 (Disposition cluster)

Branch `refactor/75-psr4-disposition-cluster` delivers **part** of ticket 75: migrate the whole Disposition\* cluster into `Theater\Disposition\` under the existing PSR-4 map.

**What this part holds:**
- `Theater\Disposition\{DispositionSupport, DispositionLifecycle, DispositionHelpers, DispositionPausen, DispositionWahl, DispositionFreeze, DispositionList, DispositionPersonConstraints}`
- Characterization tests brought each module to 100% line coverage before the move; call sites and Integration tests updated with `use` imports
- `db.php` / `dispo.php` helpers typed so PHPStan level 10 analyses the migrated tree cleanly
- Root `src/Disposition*.php` removed; `index.php` no longer `require_once`s them
- Browser paths / HTTP behaviour unchanged

**Still open for later parts:** Rehearsal\*, Casting (incl. Rolle/MiniOrm split), Board (DayBoard, BrettBoard), AppFront.

**Checks (Docker):** phpunit OK (92 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%.

**One fact:** each migrated FQCN loads via Composer PSR-4 (`class_exists`); proved by running `class_exists` in Docker after the move.

**Review:** Spec matches plan slice 4 (Disposition cluster); pin commit precedes the move; no Standards findings to fix.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-disposition-cluster`. Ticket stays open for remaining modules.

<!-- continuous-refactoring:comment -->
### Rework — request changes (behaviour preservation) — part 2

Branch `refactor/75-psr4-disposition-cluster` (HEAD `0a4bd7f`) addresses Driver request changes without merging:

1. `DispositionHelpers::technikAnhaengen` — restored `array_unique(array_filter($tech))` (via annotated `$kept`) so falsy person ids (`0` / `"0"` / `""` / `null`) are dropped again.
2. `DispositionHelpers::bestellFenster` — restored `$a += $slotA` / `$b = $p[0] + $slotB` without `(int)` casts; PHPStan kept happy with `@var int|float`.
3. `DispositionSupport::zeitraum` — dropped `!is_string` guards; `@var string` annotations only so non-string times still TypeError from `preg_match` as before.

**Checks re-run (Docker):** phpunit OK (92 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (280/280 lines).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-disposition-cluster`. Ticket stays open for remaining modules.

### Merged part 2

Branch `refactor/75-psr4-disposition-cluster` merged into `main` (local ff-only). Disposition* under Theater\\Disposition\\; remainder still open.

<!-- continuous-refactoring:comment -->
### Prepared for Driver (local, no forge) — part 3 (Rehearsal cluster)

Branch `refactor/75-psr4-rehearsal-cluster` delivers **part** of ticket 75: migrate the whole Rehearsal\* cluster into `Theater\Rehearsal\` under the existing PSR-4 map.

**What this part holds:**
- `Theater\Rehearsal\{RehearsalGuard, RehearsalClash, RehearsalTransition, RehearsalScheduler, RehearsalCall}`
- Characterization tests brought each module to 100% line coverage before the move (incl. new `RehearsalClashTest`); call sites and Integration tests updated with `use` imports
- Root `src/Rehearsal*.php` removed; `index.php` no longer `require_once`s them; `dispo.php` / `mvc.php` import the FQCNs
- PHPStan level 10 kept green with `@var` annotations (no predicate/coercion/failure-mode changes)
- Browser paths / HTTP behaviour unchanged

**Still open for later parts:** Casting (incl. Rolle/MiniOrm split), Board (DayBoard, BrettBoard), AppFront.

**Checks (Docker):** phpunit OK (127 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (629/629 lines).

**One fact:** each migrated FQCN loads via Composer PSR-4 (`class_exists`); proved by running `class_exists` in Docker after the move.

**Review:** Spec matches plan slice 5 (Rehearsal cluster); pin commit precedes the move; no Standards findings to fix.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-rehearsal-cluster`. Ticket stays open for remaining modules.


### Merged part 3

Branch `refactor/75-psr4-rehearsal-cluster` merged into `main` (local ff-only). Rehearsal* under Theater\\Rehearsal\\; remainder still open.

<!-- continuous-refactoring:comment -->
### Prepared for Driver (local, no forge) — part 4 (Casting + Board + AppFront)

Branch `refactor/75-psr4-casting-board-appfront` delivers the **remaining part** of ticket 75: migrate Casting, Board and AppFront into `Theater\` under the existing PSR-4 map (plan slice 6), and drop the last class-file `require_once`s from `index.php`.

**What this part holds:**
- `Theater\Casting\{CastChange, BesetzungList, Rolle, MiniOrm}` (`CastRoleOrm.php` split into one-class-per-file)
- `Theater\Board\{DayBoard, BrettBoard}`
- `Theater\Http\AppFront`
- Characterization tests brought each module to 100% line coverage before the move; call sites and Integration tests updated with `use` imports
- Root class files removed; `index.php` only loads procedural scripts + autoload; `mvc.php` / `casting.php` / `brett.php` import the FQCNs
- PHPStan level 10 kept green with `@var` annotations (no predicate/coercion/failure-mode changes)
- AppFront session setup made idempotent for repeated in-process dispatch (`session_status` guard + `@mkdir`); HTTP paths / behaviour unchanged
- Controllers / multi-class scripts (`mvc.php`, `casting.php`, `modern.php`) and browser templates stay at `src/` as planned

**Checks (Docker):** phpunit OK (162 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (948/948 lines).

**One fact:** each migrated FQCN loads via Composer PSR-4 (`class_exists`); proved by running `class_exists` in Docker after the move.

**Review:** Spec matches plan slice 6; pin commit precedes the move; no Standards findings to fix. Dismissed: `Rolle` has no dedicated `CoversClass` test — property bag only, exercised via `MiniOrmTest` `UsesClass`.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-casting-board-appfront`. After merge this ticket’s listed domain modules are all under `Theater\`; mark `Status: done` (controllers/templates remain a follow-up outside this ticket’s Where).

<!-- continuous-refactoring:comment -->
### Rework — request changes (behaviour preservation) — part 4

Branch `refactor/75-psr4-casting-board-appfront` addresses Driver request changes without merging:

1. `Theater\Casting\CastChange::einzelabdeckung` — dropped `(int)` coercion on the Probe id return; `@var int $id` + `return $id` so PHPStan level 10 stays green without changing pre-move failure modes.

**Checks re-run (Docker):** phpunit OK (162 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (948/948 lines).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/75-psr4-casting-board-appfront`. After merge this ticket’s listed domain modules are all under `Theater\`; mark `Status: done` (controllers/templates remain a follow-up outside this ticket’s Where).

### Merged part 4

Branch `refactor/75-psr4-casting-board-appfront` merged into `main` (local ff-only). Casting/Board/AppFront under Theater\\; ticket 75 complete.

### Merged

Ticket 75 complete: all listed domain modules under Theater\\ PSR-4.
