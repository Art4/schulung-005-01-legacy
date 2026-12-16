# Gather bootstrap db.php helpers into a Theater module

Status: done

Blocked by:

Search words: bootstrap db.php theaterDb q one schreibe Theater database helpers

Where: `src/bootstrap/db.php` — procedural helpers `theaterFile`, `theaterDb`, `q`, `one`, `schreibe`. Required from `public/index.php`, `database/seed.php`, and nearly every Integration test; `q` / `one` are called from dozens of `src/Theater/` files. Empty leftover directory `src/var/` remains after the runtime move to repo-root `var/`.

Problem: Persistence access is still a require’d script of globals beside the PSR-4 tree. After document-root layout, bootstrap is the last procedural island that every domain module and test must load by hand. A reader looking for how SQLite is opened or how writes are wrapped has to leave `Theater\` and open a side file of free functions.

Signal: Heat / leverage — evidence: `q(` appears in about 40 PHP files under `src`/`tests`/`public`/`templates` scope; `one(` in about 28; every Integration test that needs the DB `require_once`s this file. Timing after ticket 78 isolated bootstrap under `src/bootstrap/`. What the application does stays the same; only how helpers are named and loaded changes.

Continues: after ticket 78 (document-root / `var/` default).

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run together with ticket 81 as one larger merge unit (Driver call). Housekeeping 29 left alone (due 2026-12-23).

<!-- continuous-refactoring:comment -->
Plan

- **Deepened modules (with 81):** `Theater\Persistence\Db` (this ticket) and `Theater\Http\ViewHelpers` (ticket 81). One job each: own SQLite access helpers / own HTML page helpers that today live as require’d globals in `src/bootstrap/`. What disappears: `src/bootstrap/db.php`, `src/bootstrap/view.php`, empty leftover `src/var/`, and `phpstan.neon` `scanFiles` for those scripts.
- **Seam:** public static methods with the same signatures and bodies as today’s free functions (`theaterFile`, `theaterDb`, `q`, `one`, `schreibe` on `Db`; `val`, `h`, `linkTo`, `postTo`, `options`, `statusText`, `dayPicker`, `seite` on `ViewHelpers`).
- **Interface:** callers use `Db::…` / `ViewHelpers::…` (Composer PSR-4). No global function names left. HTTP paths, HTML, SQL outcomes unchanged.
- **Locality:** every `src/Theater/`, `templates/`, `public/`, `database/`, and Integration call site of those helpers moves with the modules; bootstrap directory goes when both files are gone.
- **Tests that survive:** full Integration suite (pin). New Unit tests under `tests/Unit/Persistence/` and `tests/Unit/Http/` cover the new types for the Theater coverage floor (characterize today’s behaviour; no predicate/coercion changes — annotate only).
- **Pin:** existing Integration suite that boots via bootstrap requires and exercises DB/HTML. Kind: characterization. Equivalence script not chosen: bodies move unchanged; suite already pins SQL/HTML outcomes.
- **What changes and where:**
  1. Add `src/Theater/Persistence/Db.php` and `src/Theater/Http/ViewHelpers.php` (path math for repo-root `var/` / `templates/` adjusted for new location).
  2. Rewrite every call site (`q`/`one`/`schreibe`/`theaterDb`/`theaterFile` → `Db::…`; view helpers → `ViewHelpers::…`); drop bootstrap `require`s; update templates.
  3. Delete bootstrap files; clear `scanFiles`; remove empty `src/var/`; `public/index.php` and `database/seed.php` rely on Composer autoload only for these helpers.
- **Slices:** (1) confirm Integration pin green on current tree. (2) Unit tests for the two new types (red then green with the classes). (3) migrate all call sites + delete bootstrap / scanFiles / `src/var` in one merge unit (same mechanical pattern). (4) Docker checks green; characterize until Theater coverage floor stays 100%.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; no `src/bootstrap/db.php` or `view.php`; browser URLs and observable HTML/SQL unchanged.
- **Decisions:** Default — **one MR for tickets 80 and 81** (call: larger unit if compatible; same migrate-then-delete pattern). Default — **static methods** (helpers are pure; avoids hundreds of empty `new` allocations; still a discoverable Theater class). Default — namespaces `Theater\Persistence\Db` and `Theater\Http\ViewHelpers`. BC promise none → global names removed in the same wave. No ADR-bar question. Principle weighed: Migrate callers, then delete.
- **This merge request:** whole of tickets 80 and 81.


<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/80-81-gather-bootstrap-modules` at `eacede37c63c31c9a0cfd1223b9f3643405a2e6f`. Holds: `Theater\Persistence\Db` and `Theater\Http\ViewHelpers` (instance methods); every former bootstrap helper call site migrated; `src/bootstrap/db.php` and `view.php` deleted; empty `src/var/` removed earlier; `phpstan.neon` scanFiles cleared; `public/index.php` / `database/seed.php` use Composer autoload. Browser URLs unchanged.

**Checks (Docker):** phpunit OK (190 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1056/1056 lines).

**Decision note:** plan default of static methods was switched to instance methods during implement so PHPMD StaticAccess stays green (same style as ticket 79).

### Merged

Branch `refactor/80-81-gather-bootstrap-modules` merged into `main` (local ff-only).
