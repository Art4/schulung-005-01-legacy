# Raise Rector: Type Coverage Set to full TypeDeclarationLevel

Status: done
Blocked by:

Search words: Rector: Type Coverage Set, Rector, type coverage, withTypeCoverageLevel

Raise declared type coverage from the current `withTypeCoverageLevel(10)` to the full Rector TypeDeclarationLevel rule set (65 rules; level 64 enables every rule). Earlier tickets 16 (level 1) and 85 (paths + re-apply, level raised to 10) left the Stage only partly applied against the agreed degree: all TypeDeclarationLevel rules with a clean dry-run.

**Where:** `rector.php`; PHP under `src/Theater`, `tests/Unit`, and `tests/Integration`.

**Problem:** Fulfilment for Rector type coverage needs the typing suites fully applied at the agreed degree. Level 10 enables only the first ~11 of 65 rules. The project has no external BC promise, so Rector’s native `withTypeCoverageLevel` path is used (not `art4/rector-bc-library`).

**Signal:** `rector.php` has `->withTypeCoverageLevel(10)`; vendor `TypeDeclarationLevel::RULES` has 65 entries; dry-run is clean at level 10.

**Merge request will contain:** bump `withTypeCoverageLevel` to 64 (or equivalent full type-declarations coverage without duplicating conflicting sets); one or more commits of Rector `process` output until dry-run is clean; php-cs-fixer follow-up if Rector leaves style drift; no HTML-template rewrites; browser URLs and observable behaviour unchanged.

## Comments

### Plan

<!-- continuous-refactoring:comment -->

Plan

What changes and where
- `rector.php`: raise `withTypeCoverageLevel(10)` to `withTypeCoverageLevel(64)` so every rule in Rector’s TypeDeclarationLevel list (65 rules, indices 0–64) is enabled. Do not enable `withPreparedSets(typeDeclarations: true)` alongside it (conflicts with the level API). Do not add `art4/rector-bc-library`.
- Run Rector’s own `process` on the existing paths (`src/Theater`, `tests/Unit`, `tests/Integration`) until dry-run is clean.
- Apply php-cs-fixer only where Rector left style drift; no hand-typed type annotations beyond what Rector emits.

Slices
1. Config: set `withTypeCoverageLevel(64)` (one commit with Rector process output, or config then process if the process diff is large).
2. php-cs-fixer follow-up on files Rector left off style, if any (one commit).

Done when
- `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes.
- Same Docker wrapper: `phpunit`, `phpstan analyse`, `php-cs-fixer check --config=.php-cs-fixer.dist.php --using-cache=no`, `phpmd analyze src/Theater --ruleset phpmd.xml.dist`, and Theater coverage floor (`XDEBUG_MODE=coverage`) all green.
- Browser URLs and observable behaviour unchanged.

Decisions
- Larger merge unit: jump from level 10 to 64 in one branch (AGENTS.md prefers larger tooling rollouts when checks stay green).
- Native Rector type-coverage path (BC promise none); no BC library.
- Level 64 is the max index of TypeDeclarationLevel::RULES (65 rules); values above clamp to the same set.
- If the full jump fails checks after Rector output, bisect with large steps (e.g. 10→30→50→64) and keep the highest green level; document under Decisions if short of 64.

Branch
`refactor/86-rector-type-coverage-full`

### Prepared branch (UNMERGED)

<!-- continuous-refactoring:comment -->

Prepared for Driver review (local, unmerged; no forge).

Branch `refactor/86-rector-type-coverage-full` at `cdab888e4bb6170c5358cb562824106880e67e5f` (docs tip; refactor tip `46c8b9d4b78700ce234a0eb861a76bdd1b76adb5`).

Holds:
- `rector.php`: `withTypeCoverageLevel(64)` — all 65 TypeDeclarationLevel rules (native Rector path; no `art4/rector-bc-library`)
- Rector `process` multi-pass until dry-run clean on `src/Theater`, `tests/Unit`, `tests/Integration`
- Return/void/`never` and related type declarations plus useless tag cleanup from the enabled sets

**Checks (Docker):**
- `rector process --dry-run` — OK (no remaining changes)
- phpunit — OK (197 tests)
- phpstan analyse — OK
- php-cs-fixer check — zero fixable
- phpmd analyze src/Theater — OK
- Theater coverage floor — Lines 100% (1059/1059), `.coverage-floor` = 100

Browser URLs and observable behaviour unchanged.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/86-rector-type-coverage-full`; set Status done on ticket 86 and note merge here.

### Merged

<!-- continuous-refactoring:comment -->

Branch `refactor/86-rector-type-coverage-full` ff-merged into `main` at `6305c19` (Driver review: mergeable). Feature branch deleted. `rector.php` has `withTypeCoverageLevel(64)`; dry-run clean. Status set to done.
