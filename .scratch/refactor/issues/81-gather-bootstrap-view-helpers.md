# Gather bootstrap view.php helpers into a Theater module

Status: done

Blocked by:

Search words: bootstrap view.php seite h linkTo dayPicker ViewHelpers templates

Where: `src/bootstrap/view.php` — procedural HTML helpers `val`, `h`, `linkTo`, `postTo`, `options`, `statusText`, `dayPicker`, `seite` (layout require). Used from `AppFront`, controllers, `templates/*.php`, and Integration pins that render HTML.

Problem: Page helpers sit outside `Theater\` as globals loaded only via `require_once`, while controllers and templates already live under clearer trees. Ticket 78 extracted layout markup into `templates/layout.php` but left the helper functions procedural. Callers cannot discover them through the Composer map, and PHPStan keeps them on `scanFiles`.

Signal: Timing / missing locality after the templates and document-root moves — evidence: `seite()` only wraps `templates/layout.php`; helpers are still free functions; `AppFront::brett` and controllers call `seite` / `val` / `kalender` across the bootstrap boundary. Observable HTML stays the same.

Continues: after tickets 77 and 78.

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run together with ticket 80 as one larger merge unit (Driver call). Housekeeping 29 left alone (due 2026-12-23).

<!-- continuous-refactoring:comment -->
Plan

Same plan as ticket 80 (combined merge unit). Deepened module for this ticket: `Theater\Http\ViewHelpers`. Seam: static methods `val`, `h`, `linkTo`, `postTo`, `options`, `statusText`, `dayPicker`, `seite`. Templates and controllers switch to `ViewHelpers::…`; `seite` still requires `templates/layout.php`. Done when and Decisions: see ticket 80 plan comment (one MR for 80+81, static methods, migrate-then-delete, URLs/HTML unchanged).


<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/80-81-gather-bootstrap-modules` at `eacede37c63c31c9a0cfd1223b9f3643405a2e6f`. Holds: `Theater\Persistence\Db` and `Theater\Http\ViewHelpers` (instance methods); every former bootstrap helper call site migrated; `src/bootstrap/db.php` and `view.php` deleted; empty `src/var/` removed earlier; `phpstan.neon` scanFiles cleared; `public/index.php` / `database/seed.php` use Composer autoload. Browser URLs unchanged.

**Checks (Docker):** phpunit OK (190 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1056/1056 lines).

**Decision note:** plan default of static methods was switched to instance methods during implement so PHPMD StaticAccess stays green (same style as ticket 79).

### Merged

Branch `refactor/80-81-gather-bootstrap-modules` merged into `main` (local ff-only).
