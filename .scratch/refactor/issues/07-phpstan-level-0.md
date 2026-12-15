# Introduce PHPStan Level 0

Status: done
Blocked by:

Search words: PHPStan Level 0, PHPStan

Static analysis introduced green at level 0 so defects show up without running the app, with a baseline for existing findings.

**Merge request will contain:** `phpstan/phpstan` as a dev dependency, `phpstan.neon` at level 0 with paths and baseline include, initial `phpstan-baseline.neon`, green `phpstan analyse`, and a CI gate once a CI Runner exists. No level above 0 in this change.

## Comments

### Plan

What changes and where
- Add `phpstan/phpstan` as a dev dependency in `composer.json` / `composer.lock` (Composer via Docker `composer:2` image).
- Add repo-root `phpstan.neon`: `level: 0`, `paths` from Composer autoload (`src/Theater`, `tests/Unit`), `excludePaths` includes `vendor`, `includes` baseline at `phpstan-baseline.neon`.
- Generate initial `phpstan-baseline.neon` with `vendor/bin/phpstan analyse --generate-baseline=phpstan-baseline.neon` (Docker app service). No CI job (ticket 01 CI Runner is `wontfix`).

Slices
1. `composer.json`, `composer.lock`: `phpstan/phpstan` dev dependency.
2. `phpstan.neon`, `phpstan-baseline.neon`: config and generated baseline.

Done when
- `docker compose run --rm app php vendor/bin/phpstan analyse` exits 0 with baseline included.
- `docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist` stays green.
- `docker compose run --rm app php vendor/bin/php-cs-fixer check --config=.php-cs-fixer.dist.php` reports zero fixable files.

Decisions
- Analyze PSR-4 roots only (`src/Theater`, `tests/Unit`); legacy scripts under `src/*.php` stay outside until a later structural ticket maps them.

Branch
`refactor/07-phpstan-level-0`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/07-phpstan-level-0` (commits `184ea69`, `21865c2`) delivers the whole ticket.

**Checks (Docker):** `docker compose run --rm app php vendor/bin/phpstan analyse` — OK (0 errors, empty baseline); `phpunit --configuration phpunit.xml.dist` — OK (1 test); `php-cs-fixer check` — zero fixable files. No CI gate (ticket 01 CI Runner is `wontfix`).

**Review:** Spec matches plan and `packs/php/phpstan.md` stage `phpstan-level-0`; no Standards findings.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/07-phpstan-level-0`, then set `Status: done` and note the merge commit here.

### Merged

Branch `refactor/07-phpstan-level-0` merged into `main` (local ff-only).
