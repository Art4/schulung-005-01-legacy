# Deepen AppFront session and form-write behind thinner modules

Status: done

Blocked by:

Search words: AppFront session CSRF handleWrite FormWrite Disposition Besetzung HTTP edge

Where: `Theater\Http\AppFront` — `ensureSession`, `handleWrite`, and the Disposition/Besetzung op→action maps still sit in the same front-controller class as path/method gating and Brett/Raumplan/Änderungen routing (`src/Theater/Http/AppFront.php`).

Problem: Every Disposition and Besetzung write path goes through one dense class that also owns routing and session bootstrap. PHPMD suppressions for ExcessiveClassComplexity and CouplingBetweenObjects mark the load. A change to CSRF, the op map, or session storage forces reading the whole front controller. Ticket 51 pulled dispatch out of `index.php` but left session and write handling inside `AppFront`.

Signal: Domain criticality (every write path) and Understandability / Timing after the bootstrap gather — evidence: `AppFront` PHPMD suppressions; `ensureSession` and `handleWrite` in the same class as `dispatch`; continues ticket 51. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same.

Continues: ticket 51 (AppFront extract from index dispatch).

## Comments

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run with ticket 84 as one larger HTTP-edge merge unit (Driver call). Ticket 83 left open. Housekeeping 29 left alone (due 2026-12-23).

<!-- continuous-refactoring:comment -->
Plan

Combined with ticket 84 in one merge unit (same HTTP edge; call prefers larger units).

- **Deepened modules:** (1) `Theater\Http\SessionBootstrap` — one job: session save-path under the DB file, start session, ensure CSRF token. (2) `Theater\Http\FormPostHandler` — one job: CSRF check, op→action map, `Db::schreibe`, DispoFehler→422 re-render, success redirect for Disposition/Besetzung POSTs. (3) Controllers per ticket 84. `AppFront` keeps path/method gate, Brett, Raumplan/Änderungen, and delegates session + POST writes.
- **Seam:** `AppFront::dispatch(Request): Response` unchanged for callers; `SessionBootstrap::ensure(): void`; `FormPostHandler::handle(Request, PDO, controller, showAction, path): Response`.
- **Interface:** AppFront public surface stays `dispatch` only. New types expose one public method each. Controllers: typed private PDO; no public `$d` / no `wahl`; GET actions pass an explicit view array into `ViewHelpers::renderTemplate`.
- **Locality:** Session and form-write leave `AppFront`; template variable binding leaves the controllers into `ViewHelpers::renderTemplate`; `DispositionWahl` call sites stop going through thin forwarders.
- **Tests that survive:** `AppFrontTest`, `DispositionControllerTest`, `BesetzungControllerTest`, `CastChangeTest` (stop reading `controller->orm` / `->d`; construct `MiniOrm` where needed). New Unit/Integration pins for `SessionBootstrap` and `FormPostHandler`. Drop controller `wahl` tests; `DispositionWahlTest` already covers selection.
- **Pin:** existing `AppFrontTest` POST CSRF/op/aushang/422 cases and controller liste/index render pins — run green before structure moves. Equivalence script not chosen: Response/HTML already pinned.
- **What changes and where:** add `SessionBootstrap` + `FormPostHandler`; slim `AppFront`; add `ViewHelpers::renderTemplate`; deepen both controllers; inline/remove `wahl` forwarders; update tests; keep Theater coverage at 100%.
- **Slices:** (1) pin — existing HTTP Integration suite green. (2) Unit/Integration for new types (red then green). (3) extract session + form-write; deepen controllers + renderTemplate; retire wahl forwarders. (4) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; no `extract(` in controllers; no controller/`DayBoard`/`Rehearsal*` private `wahl` forwarders; browser URLs/behaviour unchanged.
- **Decisions:** Default — two new HTTP modules (session vs form-write), not more private methods alone (deletion test: complexity concentrates in the new types). Default — `renderTemplate` hides `extract` once behind ViewHelpers (templates keep the same variable names; HTML unchanged). Default — remove public controller `wahl` (only test callers). BC promise none → PHP names of new types are additive; HTTP outcomes identical. Principle weighed: Strangler / locality on the HTTP edge. No ADR-bar question.
- **This merge request:** delivers the whole of tickets 82 and 84.

<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/82-84-http-edge-deepen` at `778bb105ba221861e56c9df7f0f52ac5e1608182` (refactor tip; docs commits follow). Holds: `SessionBootstrap` + `FormPostHandler`; AppFront delegates session/POST writes; controllers use `ViewHelpers::renderTemplate` (no inline extract); public controller `wahl` and private wahl forwarders removed; Theater coverage 100% (1061/1061). Checks (Docker): phpunit OK (196 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK. Browser URLs unchanged. Ticket 83 left open.

### Merged

Branch `refactor/82-84-http-edge-deepen` merged into `main` (local ff-only).
