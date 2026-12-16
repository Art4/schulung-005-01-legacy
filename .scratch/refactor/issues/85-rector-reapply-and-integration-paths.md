# Rector: re-apply sets and include Integration tests

Status: done

Search words: Rector, type coverage, PHPUnit Set, dry-run

Earlier Rector tickets (09, 13, 14, 16, 22) marked the PHP, dead-code, code-quality, type-coverage (level 1), and PHPUnit sets as done. After later structural merges the configured sets are no longer fully applied: `rector process --dry-run` reports remaining changes on `src/Theater` and `tests/Unit`, and `tests/Integration` is not in `rector.php` paths even though PHPUnit sets apply there.

**Where:** `rector.php`; PHP under `src/Theater`, `tests/Unit`, and `tests/Integration`.

**Problem:** Rector fulfilment requires the enabled sets to be fully applied with a clean dry-run. Leaving Integration out of paths means PHPUnit rules never run on those tests. Type coverage remains at level 1; a safe raise should be tried and kept only if checks stay green without behaviour change.

**Signal:** dry-run lists ~23 files (`PreferPHPUnitThisCallRector`, `UseIdenticalOverEqualWithSameTypeRector`, constructor promotion / readonly, and similar). No `art4/rector-bc-library` (BC promise none). Thin entry/views (`public/index.php`, `database/seed.php`, `templates/*.php`) stay out of Rector paths for this ticket.

**Merge request will contain:** `rector.php` path update to include `tests/Integration`; one or more commits of Rector `process` output until dry-run is clean; optional raise of `withTypeCoverageLevel` only if still green; no HTML-template rewrites; browser URLs and observable behaviour unchanged.

## Comments

### Plan

<!-- continuous-refactoring:comment -->

Plan

What changes and where
- `rector.php`: add `__DIR__ . '/tests/Integration'` to `withPaths` alongside `src/Theater` and `tests/Unit`. Leave `public/`, `database/`, and `templates/` out of Rector paths.
- Run Rector’s own `process` so the already-enabled sets (PHP 8.5, dead code, code quality, PHPUnit, type coverage level 1) are fully applied on those three trees.
- Try raising `withTypeCoverageLevel` one step at a time only while dry-run + phpunit + phpstan + php-cs-fixer + phpmd + coverage floor stay green and behaviour is unchanged; if a raise fails, leave level 1 and note that under Decisions. Do not add `art4/rector-bc-library`.

Slices
1. Config: add `tests/Integration` to `rector.php` paths (one commit).
2. Rector `process` only — tool output for the current sets until dry-run is clean (one commit).
3. Optional: raise type-coverage level in config, then Rector `process` for that level; keep only if all checks stay green (else revert and document).

Done when
- `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes.
- Same Docker wrapper: `phpunit`, `phpstan analyse`, `php-cs-fixer check --config=.php-cs-fixer.dist.php --using-cache=no`, `phpmd analyze src/Theater --ruleset phpmd.xml.dist`, and Theater coverage floor (XDEBUG_MODE=coverage) all green.
- Browser URLs and observable behaviour unchanged.

Decisions
- Larger merge unit: path gap + re-apply + optional type-coverage raise in one branch (Driver prefers larger tooling units).
- Native Rector type-coverage path (BC promise none); no BC library.
- Default if type-coverage raise is not green: stay at level 1.

Branch
`refactor/85-rector-reapply-integration`

### Prepared branch (UNMERGED)

<!-- continuous-refactoring:comment -->

Prepared for Driver review (local, unmerged; no forge).

Branch `refactor/85-rector-reapply-integration` at `6ba47cf9b3affae48954ee2ba29f7b979138a35a` (docs tip; refactor tip `8182998699f3c87b1fab32caffcd5da00c1eecb6`).

Holds:
- `rector.php` paths: `src/Theater`, `tests/Unit`, `tests/Integration`
- Rector re-apply of PHP 8.5 / dead-code / code-quality / PHPUnit / type-coverage sets (multi-pass until dry-run clean)
- `withTypeCoverageLevel(10)` — levels 2–10 needed no further code changes on this tree; dry-run stayed clean (native Rector path; no `art4/rector-bc-library`)
- php-cs-fixer follow-up on five files Rector left off style
- Rework: removed leftover no-op / 6th-arg `(new DispositionKalender())->band($other)` from `RehearsalTransitionTest` after unused `$p` removal

**Checks (Docker):**
- `rector process --dry-run` — OK (no remaining changes)
- phpunit — OK (197 tests)
- phpstan analyse — OK
- php-cs-fixer check — zero fixable
- phpmd analyze src/Theater — OK
- Theater coverage floor — Lines 100% (1059/1059), `.coverage-floor` = 100

Browser URLs and observable behaviour unchanged. Thin entry/views left out of Rector paths on purpose.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/85-rector-reapply-integration`; set Status done on ticket 85 and note merge here.

### Rework (request changes)

<!-- continuous-refactoring:comment -->

Driver request changes: drop leftover `DispositionKalender::band($other)` no-op and 6th-arg call sites in `tests/Integration/Disposition/RehearsalTransitionTest.php` after unused `$p` removal from `assertPersonenUebergaenge`. Tip SHA synced to branch HEAD after the fix.

### Merged

Branch `refactor/85-rector-reapply-integration` merged into `main` (local ff-only).
