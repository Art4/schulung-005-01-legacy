# Introduce Rector: Type Coverage Set

Status: done

Search words: Rector: Type Coverage Set, Rector

Enable Rector type-coverage level 1 on `src/Theater` and `tests/Unit`, fully applied with `rector process` clean. Roave BC check was declined (ticket 10); use Rector's native type-declaration sets, not the BC-library path.

**Merge request will contain:** `rector.php` with `withTypeCoverageLevel(1)`, one commit of `rector process` output only, PHPStan baseline adjustments if needed.

## Comments

### Plan

- `rector.php`: add `->withTypeCoverageLevel(1)` alongside existing PHP 8.5, dead-code, and code-quality sets.
- Run `vendor/bin/rector process` until dry-run is clean (no code diffs at level 1 for current tree).

**Done when:** `rector process --dry-run` OK; `phpstan analyse`, `phpunit`, `php-cs-fixer check` green.

### Branch `refactor/16-17-type-coverage-phpstan-l5`

<!-- continuous-refactoring:comment -->

Prepared branch for Driver review (branch unmerged per Driver).

**Checks (Docker):** rector dry-run — OK; type coverage level 1 enabled in config.

### Merged

Branch `refactor/16-17-type-coverage-phpstan-l5` merged into `main` (local ff-only).
