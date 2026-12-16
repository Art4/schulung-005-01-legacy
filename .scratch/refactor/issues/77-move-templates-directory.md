# Move HTML/PHP templates from src/ to templates/

Status: done

Blocked by:

Search words: templates directory dispo-view casting-view brett view HTML PHP

Where: Pure view/partial PHP under `src/` that is only `require`d for HTML rendering — `dispo-view.php` and `dispo-view-*.php`, `casting-view.php`, and `brett.php` (markup after `BrettBoard::load`). Shared helpers stay in `src/view.php`. Controllers / domain / `index.php` composition root stay under `src/`.

Problem: Markup lives beside domain and controller scripts under `src/`, so a reader looking for application code has to skip view files, and a later Twig or layout split has no clear home. Ticket 75 closed with templates left as a follow-up; ticket 76 migrates controllers and deliberately leaves browser templates at the same filesystem paths until this move.

Signal: Timing / missing locality relative to a clear `templates/` root — evidence: ticket 75 “controllers/templates remain a follow-up”; `Theater\Http\DispositionController::listeAction` and `Theater\Http\BesetzungController::indexAction` `require` view files; `AppFront::brett` requires `brett.php`. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same; only filesystem locations and PHP `require`/`include` paths change.

Continues: ticket 75 (domain under `Theater\`); after ticket 76 (controllers under `Theater\Http`).

## Comments

<!-- continuous-refactoring:comment -->
Plan

- **Deepened / gathered modules:** Project-root `templates/` holds the HTML PHP views formerly under `src/` (`dispo-view.php` + section partials, `casting-view.php`, `brett.php`). One job: markup and view-local `require`s. Controllers and `AppFront` keep their public jobs; they only change the filesystem path they `require`.
- **Seam:** `DispositionController::listeAction`, `BesetzungController::indexAction`, `AppFront::brett` rendered HTML; HTTP routes `/disposition`, `/besetzung`, `/brett` and status codes unchanged. Observable HTML strings stay identical (existing dispo-view pin fixture).
- **Interface:** Callers pass the same locals into `require`; templates keep `__DIR__`-relative partial requires among themselves. No new public PHP type.
- **Locality:** All moved views sit under `templates/`. `src/view.php` (helpers) stays. Controllers live in `Theater\Http\` (ticket 76 done). Document root stays `src/` (`Dockerfile` `-t src`); `compose.yaml` mounts `.:/app`, so `templates/` is available in the container without a new volume.
- **Tests that survive:** `Tickets72to74PinTest` (update require path to `templates/dispo-view.php`); other integration tests that only load `src/view.php` unchanged; Brett / Disposition / Besetzung integration coverage via existing suite.
- **Pin:** existing `Tickets72to74PinTest` HTML fixture + full PHPUnit. Kind: characterization + HTML snapshot already present. Equivalence script not chosen: fixture pin covers Disposition HTML; Brett and Besetzung stay covered by existing integration paths with identical markup after path-only change.
- **What changes and where:** `git mv` view files to `templates/`; update `require` in `Theater\Http\DispositionController`, `BesetzungController`, `AppFront` to `dirname(__DIR__, 3) . '/templates/…'` (Http → Theater → src → repo root); update pin test path; add `templates/` to PHP CS Fixer finder; no phpstan path change (views were never analysed). Thin stubs `mvc.php` / `casting.php` unchanged.
- **Slices:** (1) confirm pin green on current tree. (2) move files + update require paths + CS Fixer finder + pin path. (3) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; no `dispo-view*` / `casting-view.php` / `brett.php` left under `src/`; browser URLs unchanged.
- **Decisions:** Default — move `brett.php` into `templates/` and point `AppFront` at it (URL `/brett` unchanged; file is pure markup after `BrettBoard::load`). Default — leave `src/view.php` in place (helpers, not a view-only partial). Default — include `templates/` in the CS Fixer finder. Default — after ticket 76, edit PSR-4 controllers (not `mvc.php`/`casting.php` stubs). BC promise none → filesystem paths change; HTTP and HTML outcomes stay identical. Principle weighed: Strangler / locality — markup leaves the application script tree; technique: move + update requires. No ADR-bar question.

<!-- continuous-refactoring:comment -->
Rework after ticket 76 on main: branch recreated from `841b356`. Require updates target `Theater\Http\DispositionController`, `BesetzungController`, and `AppFront` (`dirname(__DIR__, 3) . '/templates/…'`). Stubs `mvc.php`/`casting.php` untouched.

<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/77-move-templates` at tip below after this docs commit. Recreated on main after ticket 76. Holds: `templates/` with `dispo-view*.php`, `casting-view.php`, `brett.php`; require path updates in `Theater\Http\DispositionController`, `BesetzungController`, `AppFront`, and the dispo-view pin test (`dirname(__DIR__, 3) . '/templates/…'`); CS Fixer finder includes `templates/`. Thin stubs `mvc.php`/`casting.php` unchanged. `src/view.php` unchanged. Browser URLs unchanged.

**Checks (Docker):** phpunit OK (180 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1014/1014 lines).

**One fact:** views are only `require`d via PHP filesystem paths; HTTP document root stays `src/` (`Dockerfile` `-t src`); `compose.yaml` mounts `.:/app` so `templates/` is in the container. Proved by reading those files and green pin + suite.

### Merged

Branch `refactor/77-move-templates` merged into `main` (local ff-only).
