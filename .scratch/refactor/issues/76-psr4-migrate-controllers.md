# Migrate HTTP controllers into Theater\ PSR-4

Status: done

Blocked by:

Search words: PSR-4 Theater controllers DispositionController BesetzungController Raumplan Aenderungs

Where: Un-namespaced controller and service classes still sitting in multi-class scripts at `src/mvc.php` (`DispositionController`), `src/casting.php` (`BesetzungController`), and `src/modern.php` (`RaumplanService`, `RaumplanController`, `AenderungsService`, `AenderungsController`). Composer already maps `Theater\\` → `src/Theater/`; ticket 75 moved the domain modules and left these controllers for a follow-up. Browser entry scripts and templates (`index.php`, `dispo-view*.php`, `casting-view.php`, `brett.php`) stay at the same paths.

Problem: `AppFront` and Integration tests still reach controllers only after hand-written `require_once` of those scripts. The controllers are the remaining class surface outside the PSR-4 map; leaving them at `src/` keeps `index.php` wired by includes and keeps PHPStan analysing them only via `scanFiles`.

Signal: Timing / missing locality relative to the PSR-4 goal — evidence: ticket 75 closed with “controllers/templates remain a follow-up”; `src/Theater/Http/AppFront.php` imports the global class names; `src/index.php` still `require_once`s `mvc.php`, `casting.php`, `modern.php`. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same.

Continues: ticket 75 (domain modules under Theater\).

## Comments

<!-- continuous-refactoring:comment -->
Plan

- **Deepened module:** Each listed controller/service becomes a PSR-4 class under `Theater\Http\` (same public methods and behaviour). The one job of this move is autoloading by convention; no domain or HTTP behaviour change.
- **Seam:** Public constructors and methods of `DispositionController`, `BesetzungController`, `RaumplanService`, `RaumplanController`, `AenderungsService`, `AenderungsController`; browser URLs (`/disposition`, `/besetzung`, `/raumplan`, `/aenderungen`) and template paths (`src/dispo-view*.php`, `src/casting-view.php`, `src/brett.php`) stay as today.
- **Interface:** Unchanged method signatures; FQCNs gain `Theater\Http\`. `AppFront` and Integration tests get `use` imports. Thin stubs remain at `src/mvc.php`, `src/casting.php`, `src/modern.php` so existing `require_once` entry surfaces keep working.
- **Locality:** Controllers and their paired services move together under `Theater\Http\` (beside `AppFront`). Template `require` paths inside controllers are rewritten from `__DIR__` to `dirname(__DIR__, 2)` so they still load files under `src/`. Ticket 77 (templates move) stays unmerged and out of scope.
- **Tests that survive:** Existing Integration characterization that reaches these types via `AppFront` or controller helpers (`AppFrontTest`, `Rehearsal*Test`, `DayBoardTest`, `CastChangeTest`); update `use` / drop obsolete `require_once` of the multi-class scripts. New `#[CoversClass]` Integration tests so each migrated type hits 100% line coverage under the Theater floor.
- **Pin:** Existing Integration suite (especially `AppFrontTest` + Disposition/Casting tests that construct the controllers). Kind: characterization. Equivalence script not chosen: HTTP/HTML/SQL side effects already pinned by that suite.
- **What changes and where:**
  1. Characterization tests for all six types (pass against current global classes first, or land with the move).
  2. Move into `src/Theater/Http/{DispositionController,BesetzungController,RaumplanService,RaumplanController,AenderungsService,AenderungsController}.php` with `namespace Theater\Http`.
  3. Fix template requires to `dirname(__DIR__, 2) . '/dispo-view.php'` / `casting-view.php`.
  4. Update `AppFront` and tests to the new FQCNs; replace `mvc.php` / `casting.php` / `modern.php` with thin stubs; drop them from `phpstan.neon` `scanFiles` (classes are under `paths`).
  5. PHPStan level 10 / PHPMD: annotate only — no predicate/coercion/failure-mode drift; Theater coverage floor stays 100%.
- **Slices:** (1) pin — existing suite green on main tip. (2) characterization tests for the six types. (3) migrate all six into `Theater\Http\`, thin stubs, update call sites, dump-autoload; checks green. One merge unit (call prefers larger units; six small classes, reviewable).
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; `class_exists` for each migrated FQCN via Composer; `index.php` may still `require_once` the thin stubs; browser paths and HTTP behaviour unchanged; templates still under `src/`.
- **Decisions:** Default — controllers/services under `Theater\Http\` (HTTP edge beside `AppFront`), not domain subnamespaces. Default — keep thin stub files at the old script paths (Strangler Fig / entry surface). Default — one merge unit for all six. BC promise none → public PHP names change; HTTP URLs and HTML/SQL outcomes stay identical. Principle weighed: Strangler Fig; technique: move + update imports.
- **This merge request:** delivers the **whole** ticket.

<!-- continuous-refactoring:comment -->
### Prepared for Driver (local, no forge)

Branch `refactor/76-psr4-migrate-controllers` delivers ticket 76: migrate HTTP controllers/services into `Theater\Http\` under the existing PSR-4 map.

**What it holds:**
- `Theater\Http\{DispositionController, BesetzungController, RaumplanService, RaumplanController, AenderungsService, AenderungsController}`
- Characterization tests (`#[CoversClass]`) for each type before the move; call sites and Integration tests updated with `use` imports
- Thin stubs at `src/mvc.php`, `src/casting.php`, `src/modern.php`; `index.php` still `require_once`s them
- Template requires use `dirname(__DIR__, 2)` so `src/dispo-view*.php` / `src/casting-view.php` stay at their main paths (ticket 77 unmerged, out of scope)
- PHPStan level 10 kept green with `@var` / phpdoc annotations (incl. `h`/`seite` return docs in `view.php`); no predicate/coercion/failure-mode drift
- Browser paths / HTTP behaviour unchanged

**Checks (Docker):** phpunit OK (180 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1014/1014 lines).

**One fact:** each migrated FQCN loads via Composer PSR-4 (`class_exists`); proved by running `class_exists` in Docker after the move. Template paths still resolve under `src/` (read in source + Integration render tests).

**Review:** Spec matches plan (pin → characterize → migrate); no Standards findings to fix. Dismissed: controllers remain thin delegates (pre-existing edge shape; plan keeps them).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/76-psr4-migrate-controllers`. Then mark ticket `Status: done`. Leave `refactor/77-move-templates` unmerged until after this lands.


### Merged

Branch `refactor/76-psr4-migrate-controllers` merged into `main` (local ff-only).
