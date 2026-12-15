# Raise to PHPStan Level 1

Status: done
Blocked by: 07

Search words: PHPStan Level 1, PHPStan

Raise static analysis one step on the PHPStan level chain so more likely-undefined symbols and missing types are caught, still with a baseline for anything that remains at this level.

**Merge request will contain:** a single-line bump of `level` in `phpstan.neon` from 0 to 1, a regenerated `phpstan-baseline.neon`, and only source fixes needed to keep `vendor/bin/phpstan analyse` green. No unrelated refactors.

## Comments

### Plan

What changes and where
- `phpstan.neon`: change `parameters.level` from `0` to `1`.
- Regenerate `phpstan-baseline.neon` with `vendor/bin/phpstan analyse --generate-baseline=phpstan-baseline.neon` (Docker `app` service).
- Fix any new findings at level 1 in `src/Theater` or `tests/Unit` if the baseline is not empty after generation.

Slices
1. `phpstan.neon` level bump and regenerated baseline (and fixes if required).

Done when
- `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpstan analyse` exits 0 at level 1 with the committed baseline.
- `docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist` stays green.
- `docker compose run --rm app php vendor/bin/php-cs-fixer check --config=.php-cs-fixer.dist.php` reports zero fixable files.

Decisions
- Scope stays `src/Theater` and `tests/Unit` as in ticket 07; legacy `src/*.php` scripts remain outside PHPStan until a structural ticket maps them.

Branch
`refactor/08-phpstan-level-1`

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (no remote forge; branch unmerged per Driver).

Branch `refactor/08-phpstan-level-1` delivers the whole ticket.

**Checks (Docker):** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpstan analyse` — OK at level 1, empty baseline; `phpunit --configuration phpunit.xml.dist` — OK (1 test); `php-cs-fixer check` — zero fixable files. No CI gate (ticket 01 CI Runner is `wontfix`).

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/08-phpstan-level-1`, then set `Status: done` and note the merge commit here.

### Merged

Branch `refactor/08-phpstan-level-1` merged into `main` (local ff-only).
