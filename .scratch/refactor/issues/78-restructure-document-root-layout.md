# Restructure document root and leftover src/ layout

Status: done

Blocked by:

Search words: public document root bootstrap database var layout front controller seite templates

Where: Leftover procedural and runtime layout under `src/` after the PSR-4 and templates moves — `src/index.php` as HTTP document root, empty stub scripts `mvc.php` / `casting.php` / `modern.php` / `http.php`, bootstrap helpers `db.php` / `view.php` / `dispo.php`, seed/schema beside application code, and runtime data under `src/var/`. Layout HTML still lives inside `seite()` in the view helpers.

Problem: The HTTP document root is still the application tree; empty stubs clutter `src/`; bootstrap, seed/schema and runtime data sit beside domain code; and page chrome markup shares a file with view helpers. A reader looking for `Theater\` code or for how the app boots has to skip several unrelated concerns. Ticket 77 moved browser views to `templates/` and left document root at `src/` on purpose.

Signal: Timing / missing locality relative to a conventional document-root layout — evidence: `Dockerfile` `CMD` still uses `-t src src/index.php`; stubs are comment-only; `docker-entrypoint.sh` and `theaterFile()` default to `src/var/theater.sqlite`; `seite()` embeds the full HTML chrome. What the application does (HTTP paths, status codes, HTML, SQL outcomes) stays the same; only filesystem locations, require paths, and the PHP built-in server document root change. Browser URLs (`/`, `/brett`, …) stay unchanged.

Continues: after ticket 77 (`templates/`).

## Comments

<!-- continuous-refactoring:comment -->
Plan

- **Deepened / gathered modules:** Conventional document root `public/` with thin front controller; bootstrap helpers under `src/bootstrap/`; page chrome in `templates/layout.php`; seed/schema under `database/`; runtime data under repo-root `var/`. One job each. Stubs `mvc.php` / `casting.php` / `modern.php` / `http.php` deleted. Old `src/index.php` removed (must not remain as server entry).
- **Seam:** HTTP routes `/`, `/brett`, `/disposition`, `/besetzung`, `/raumplan`, `/aenderungen` and status codes unchanged. Observable HTML strings stay identical (existing pin fixtures + suite). SQLite path changes only when `THEATER_DB` is unset — default moves from `src/var/` to `var/`; existing DB file is moved, not wiped.
- **Interface:** `dispatch(Request)` and helpers (`theaterFile`, `seite`, `h`, `linkTo`, …) keep the same call shapes; only require paths and default filesystem locations change. No new public PHP type required.
- **Locality:** `public/index.php` is the only HTTP entry; `src/Theater/` stays domain/HTTP classes; bootstrap is `src/bootstrap/{db,view,dispo}.php`; markup under `templates/`; ops scripts under `database/`; writable runtime under `var/`.
- **Tests that survive:** Full Integration suite; update require paths to `src/bootstrap/…`, `database/schema.sql`, and `public/index.php` (AppFrontTest); coverage clover path to `var/coverage/`.
- **Pin:** existing suite + Disposition HTML pin (`Tickets72to74PinTest`). Kind: characterization. Equivalence script not chosen: path-only moves with identical markup and HTTP behaviour.
- **What changes and where:**
  1. Create `public/index.php` (autoload + bootstrap requires + AppFront dispatch); Dockerfile `CMD php -S 0.0.0.0:8080 -t public public/index.php`; delete stubs and `src/index.php`.
  2. `git mv` `src/db.php` `src/view.php` `src/dispo.php` → `src/bootstrap/`; update all requires (app + tests) and phpstan `scanFiles`.
  3. Extract `seite()` HTML into `templates/layout.php`; keep helpers in bootstrap `view.php`; markup equivalent.
  4. `git mv` `src/seed.php` `src/schema.sql` → `database/`; update `bin/seed`, `docker-entrypoint.sh`, seed’s db require.
  5. Move runtime default to repo-root `var/` (preserve `theater.sqlite` + sessions if present); update `theaterFile()`, entrypoint, gitignore, `tests/README.md` coverage commands. Do not edit `AGENTS.md` in this branch (human wording asked separately).
- **Slices:** (1) confirm pin green on current tree. (2) all five layout moves in one merge unit (larger unit preferred; Docker checks stay green). (3) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; Dockerfile serves `-t public`; no stub files; no `src/index.php` as entry; browser URLs unchanged.
- **Decisions:** Default — batch all five steps in one branch (larger merge unit; reviewable; checks green). Default — `templates/layout.php` for `seite()` chrome only; helpers stay in bootstrap view. Default — leave `AGENTS.md` wording for the human (suite does not change it unsupervised). BC promise none → filesystem paths change; HTTP and HTML outcomes stay identical. Principle weighed: Strangler / locality — document root and runtime leave the application tree. No ADR-bar question.

<!-- continuous-refactoring:comment -->
Claimed by continuous-refactoring-run for the document-root / leftover src/ layout goal (Driver round). Housekeeping 29 left alone (due 2026-12-23).

<!-- continuous-refactoring:comment -->
Prepared branch (UNMERGED — leave for Driver): `refactor/78-document-root-layout` at `2f8a18201b28cf39a22f3fa29341968b8fc6adbc`. Holds: `public/index.php` thin front controller; Dockerfile `-t public public/index.php`; stubs and `src/index.php` removed; `src/bootstrap/{db,view,dispo}.php`; `templates/layout.php` for `seite()` chrome; `database/{seed.php,schema.sql}`; default runtime under repo-root `var/` (existing sqlite moved, not wiped); requires/tests/phpstan/CS Fixer/entrypoint/bin/seed/tests README updated. `AGENTS.md` left unchanged (human wording asked). Browser URLs unchanged.

**Checks (Docker):** phpunit OK (180 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1014/1014 lines).

### Merged

Branch `refactor/78-document-root-layout` merged into `main` (local ff-only).
