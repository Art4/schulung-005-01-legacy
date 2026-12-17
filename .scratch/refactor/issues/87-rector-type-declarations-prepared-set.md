# Switch Rector type coverage to the prepared typeDeclarations set

Status: done
Blocked by:

Search words: Rector typeDeclarations, withPreparedSets typeDeclarations, withTypeCoverageLevel, type coverage

Finish Rector type coverage by dropping the level API and enabling Rector’s prepared type-declarations set instead. Tickets 16 and 86 raised `withTypeCoverageLevel` to 64; that path stays in conflict with the prepared set and is not the intended end state.

**Where:** `rector.php`; PHP under `src/Theater`, `tests/Unit`, and `tests/Integration`.

**Problem:** `rector.php` still ends with `->withTypeCoverageLevel(64)`. That call conflicts with `withPreparedSets(typeDeclarations: true)`. The project has no external BC promise, so Rector’s native prepared set is the path (not `art4/rector-bc-library`).

**Signal:** `rector.php` has `withTypeCoverageLevel(64)` and `withPreparedSets(deadCode: true, codeQuality: true, phpunitCodeQuality: true)` without `typeDeclarations: true`.

**Merge request will contain:** remove `withTypeCoverageLevel`; add `typeDeclarations: true` on the existing `withPreparedSets(...)` call; Rector `process` until dry-run is clean if the prepared set still finds changes; php-cs-fixer follow-up only if Rector leaves style drift; no HTML-template rewrites; browser URLs and observable behaviour unchanged.

## Comments

### Plan

<!-- continuous-refactoring:comment -->

Plan

What changes and where
- `rector.php`: remove `->withTypeCoverageLevel(64)`; add `typeDeclarations: true` to the existing `withPreparedSets(...)` call so it reads `withPreparedSets(deadCode: true, codeQuality: true, phpunitCodeQuality: true, typeDeclarations: true)`. Do not keep both APIs (they conflict). Do not add `art4/rector-bc-library`.
- Run Rector’s own `process` on the existing paths (`src/Theater`, `tests/Unit`, `tests/Integration`) until dry-run is clean, if the prepared set still reports changes beyond what level 64 already applied.
- Apply php-cs-fixer only where Rector left style drift; no hand-typed type annotations beyond what Rector emits.

Slices
1. Config: switch to prepared `typeDeclarations` and remove the level call; one commit with any Rector process output needed for a clean dry-run.
2. php-cs-fixer follow-up on files Rector left off style, if any (one commit).

Done when
- `rector.php` has no `withTypeCoverageLevel` and has `typeDeclarations: true` on `withPreparedSets`.
- `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes.
- Same Docker wrapper: `phpunit`, `phpstan analyse`, `php-cs-fixer check --config=.php-cs-fixer.dist.php --using-cache=no`, `phpmd analyze src/Theater --ruleset phpmd.xml.dist`, and Theater coverage floor (`XDEBUG_MODE=coverage`) all green.
- Browser URLs and observable behaviour unchanged.

Decisions
- Native Rector prepared-set path (BC promise none); no BC library.
- Level API removed entirely; prepared set alone — they conflict if combined.
- Larger merge unit: config switch plus any remaining Rector output in one branch.

Branch
`refactor/87-rector-type-declarations-prepared-set`

### Prepared branch (UNMERGED)

<!-- continuous-refactoring:comment -->

Prepared for Driver review (local, unmerged; no forge).

Branch `refactor/87-rector-type-declarations-prepared-set` at `aaffe623f1b57aa4c3f83f4434c865869a5bf1af` (docs tip; refactor tip `f20056ab14af5599b34f8ac7469cea88746feeb3`).

Holds:
- `rector.php`: removed `withTypeCoverageLevel(64)`; `withPreparedSets(..., typeDeclarations: true)` — native Rector prepared set; no `art4/rector-bc-library`
- No further Rector process output: dry-run already clean after the config switch (level 64 had applied the same typing suite)

**Checks (Docker):**
- `rector process --dry-run` — OK (no remaining changes)
- phpunit — OK (197 tests)
- phpstan analyse — OK
- php-cs-fixer check — zero fixable
- phpmd analyze src/Theater — OK
- Theater coverage floor — Lines 100%, `.coverage-floor` = 100

Browser URLs and observable behaviour unchanged.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/87-rector-type-declarations-prepared-set`; set Status done on ticket 87 and note merge here.

### Merged (Driver)

<!-- continuous-refactoring:comment -->

Branch `refactor/87-rector-type-declarations-prepared-set` ff-merged into `main` at `7d7853a` (Driver review: mergeable). Feature branch deleted. `rector.php` has `withPreparedSets(..., typeDeclarations: true)` and no `withTypeCoverageLevel`. Status set to done.
