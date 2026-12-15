# Introduce Rector: PHP Set

Status: done
Blocked by: 05, 07

Search words: Rector: PHP Set, Rector

Adopt Rector with its PHP-version rule set up to the project's declared PHP floor (`^8.5`), so safe mechanical upgrades and later Rector sets (dead code, code quality, type coverage) have a gate. Rector runs after PHPStan and PHP CS Fixer are in place.

**Merge request will contain:** `rector/rector` as a dev dependency, `rector.php` configuring the PHP set up to PHP 8.5, and one merge request per PHP version level applying Rector's changes while keeping PHPStan green via baseline shrinking. Does not change `require.php` or `config.platform.php`.

## Comments

### Plan

What changes and where
- Add `rector/rector` `^2` to `composer.json` / `composer.lock` (Composer via Docker `composer:2` image).
- Add `rector.php` at repo root with paths `src/Theater` and `tests/Unit` (aligned with PHPStan scope). First part uses `->withPhpSets(php80: true)`; later parts raise the ceiling through PHP 8.5 via `withPhpSets(php81: true)` … `php85: true`, then replace with parameterless `->withPhpSets()` once all levels are applied.
- Run Rector for the active set; one commit holds only Rector’s diffs.

Slices
1. `composer.json`, `composer.lock`, `rector.php` (PHP 8.0 set enabled).
2. Rector `process` output for the PHP 8.0 set.

Done when (this part)
- `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes for the configured set (PHP 8.0).
- `docker compose run --rm app php vendor/bin/phpstan analyse` exits 0.
- `docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist` stays green.
- `docker compose run --rm app php vendor/bin/php-cs-fixer check --config=.php-cs-fixer.dist.php --using-cache=no` reports zero fixable files.

Decisions
- Scope matches PHPStan paths; legacy `src/*.php` scripts stay out of Rector until a structural ticket maps them.

This merge request
- Part 1: adoption plus PHP **8.0** level only. PHP **8.1–8.5** sets still need separate branches (dry-run shows one file would change at each higher level on current code).

Branch
`refactor/09-rector-php-set`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/09-rector-php-set` delivers **part 1** of ticket 09 (Rector adoption + PHP 8.0 set applied).

**Checks (Docker):** `rector process --dry-run` — no changes at PHP 8.0 set; `phpstan analyse` — OK; `phpunit` — OK (1 test); `php-cs-fixer check --using-cache=no` — zero fixable files.

**Stays on ticket:** raise `rector.php` through PHP 8.1–8.5 sets and apply each level (one prepared branch per level or sequential parts).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/09-rector-php-set`; keep `Status: ready-for-agent` until PHP 8.5 set is fully applied, then `Status: done`.

### Part merged

Branch `refactor/09-rector-php-set` (PHP 8.0 part) merged into `main` (local ff-only). Ticket stays open for PHP 8.1–8.5 levels.

### Plan (part 2 — PHP 8.1)

What changes and where
- `rector.php`: set `->withPhpSets(php81: true)` (Rector allows only one version target; it applies all rules up to 8.1, including those already applied at 8.0).
- Run `vendor/bin/rector process`; one commit holds config plus Rector’s diffs only.

Done when (this part)
- `docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes for the PHP 8.1 set.
- `phpstan analyse`, `phpunit`, `php-cs-fixer check --using-cache=no` stay green.

Branch
`refactor/09-rector-php-set-php81`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/09-rector-php-set-php81` delivers **part 2** of ticket 09 (PHP **8.1** set applied).

**Checks (Docker):** `rector process --dry-run` — no changes at PHP 8.1 set; `phpstan analyse` — OK; `phpunit` — OK (1 test); `php-cs-fixer check --using-cache=no` — zero fixable files.

**Stays on ticket:** raise `rector.php` through PHP 8.2–8.5 sets and apply each level (one prepared branch per level).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/09-rector-php-set-php81`; keep `Status: ready-for-agent` until PHP 8.5 set is fully applied, then `Status: done`.

### Part merged (PHP 8.1)

Branch `refactor/09-rector-php-set-php81` merged into `main` (local ff-only). Ticket stays open for PHP 8.2–8.5.

### Plan (part 3 — PHP 8.2)

What changes and where
- `rector.php`: set `->withPhpSets(php82: true)` (Rector applies all rules up to 8.2, including those already applied at 8.0–8.1).
- Run `vendor/bin/rector process`; one commit holds config plus Rector’s diffs only.

Done when (this part)
- `docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes for the PHP 8.2 set.
- `phpstan analyse`, `phpunit`, `php-cs-fixer check --using-cache=no` stay green.

Branch
`refactor/09-rector-php-set-php82`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/09-rector-php-set-php82` delivers **part 3** of ticket 09 (PHP **8.2** set applied).

**Checks (Docker):** `rector process --dry-run` — no changes at PHP 8.2 set; `phpstan analyse` — OK; `phpunit` — OK (1 test); `php-cs-fixer check --using-cache=no` — zero fixable files.

**Stays on ticket:** raise `rector.php` through PHP 8.3–8.5 sets and apply each level (one prepared branch per level).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/09-rector-php-set-php82`; keep `Status: ready-for-agent` until PHP 8.5 set is fully applied, then `Status: done`.

### Part merged (PHP 8.2)

Branch `refactor/09-rector-php-set-php82` merged into `main` (local ff-only). Ticket stays open for PHP 8.3–8.5.

### Plan (part 4 — PHP 8.3)

What changes and where
- `rector.php`: set `->withPhpSets(php83: true)` (Rector applies all rules up to 8.3, including those already applied at 8.0–8.2).
- Run `vendor/bin/rector process`; one commit holds config plus Rector’s diffs only (dry-run showed no source changes at this level on current code).

Done when (this part)
- `docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes for the PHP 8.3 set.
- `phpstan analyse`, `phpunit`, `php-cs-fixer check --using-cache=no` stay green.

Branch
`refactor/09-rector-php-set-php83`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/09-rector-php-set-php83` delivers **part 4** of ticket 09 (PHP **8.3** set applied in configuration; no Rector source diffs at this level).

**Checks (Docker):** `rector process --dry-run` — no changes at PHP 8.3 set; `phpstan analyse` — OK; `phpunit` — OK (1 test); `php-cs-fixer check --using-cache=no` — zero fixable files.

**Stays on ticket:** raise `rector.php` through PHP 8.4–8.5 sets and apply each level (one prepared branch per level).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/09-rector-php-set-php83`; keep `Status: ready-for-agent` until PHP 8.5 set is fully applied, then `Status: done`.

### Plan (parts 4–6 — PHP 8.3–8.5, one MR)

Per AGENTS.md: agent reviews allow larger rollouts. Raise `rector.php` from PHP 8.2 to `withPhpSets(php85: true)` in one branch (covers 8.3–8.5). No further source rewrites beyond what 8.2 already applied. Docker checks: rector dry-run, phpstan, phpunit, php-cs-fixer.

### Merged

Branch `refactor/09-rector-php-set-php83` (enlarged to PHP 8.5) merged into `main` (local ff-only). Stage fulfilled at project PHP ^8.5.

