# Deepen Disposition and Besetzung controllers past extract and thin wahl

Status: done

Blocked by:

Search words: DispositionController BesetzungController extract listeAction indexAction wahl PDO ViewHelpers

Where: `Theater\Http\DispositionController` and `Theater\Http\BesetzungController` — GET actions still `extract()` the list view-model into the local scope for templates; PDO is a public `$d`; `DispositionController::wahl` and private `wahl` forwarders on `DayBoard` / `RehearsalScheduler` / `RehearsalCall` are one-line delegates to `DispositionWahl`.

Problem: Template variable binding is invisible (`extract` + EXTR_SKIP), so a reader cannot see which keys `DispositionList` / `BesetzungList` must supply. Public PDO and leftover `wahl` pass-throughs keep a shallow HTTP edge after tickets 31, 47, and 54 moved domain work out. Coverage pins call `controller->wahl` only to keep the thin method green.

Signal: Missing locality (list loaders and templates coupled through ambient variables) and Timing after the templates move — evidence: `extract(...)` in both controllers; private `wahl` forwarders; continues tickets 31, 47, 54. What the application does (HTTP paths, HTML, SQL) stays the same.

Continues: tickets 31 (controller deepen), 47 (DispositionWahl gather), 54 (DispositionList gather).

## Comments

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run with ticket 82 as one larger HTTP-edge merge unit (Driver call). Ticket 83 left open. Housekeeping 29 left alone (due 2026-12-23).

<!-- continuous-refactoring:comment -->
Plan

Same plan as ticket 82 (combined merge unit). Deepened modules for this ticket: `DispositionController` / `BesetzungController` (typed private PDO; `ViewHelpers::renderTemplate` instead of inline `extract`; no public `wahl`) and call-site retirement of thin `wahl` forwarders on `DayBoard` / `RehearsalScheduler` / `RehearsalCall`. Seam / Done when / Decisions: see ticket 82 plan comment.

<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/82-84-http-edge-deepen` at `778bb105ba221861e56c9df7f0f52ac5e1608182` (refactor tip; docs commits follow). Holds: `SessionBootstrap` + `FormPostHandler`; AppFront delegates session/POST writes; controllers use `ViewHelpers::renderTemplate` (no inline extract); public controller `wahl` and private wahl forwarders removed; Theater coverage 100% (1061/1061). Checks (Docker): phpunit OK (196 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK. Browser URLs unchanged. Ticket 83 left open.

### Merged

Branch `refactor/82-84-http-edge-deepen` merged into `main` (local ff-only).
