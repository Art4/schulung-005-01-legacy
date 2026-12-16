# Introduce Rector: PHPUnit Set

Status: done
Blocked by: 06, 14

Search words: Rector: PHPUnit Set, Rector

Enable and fully apply Rector's PHPUnit rule set on `tests/Unit` while keeping PHPStan and PHPUnit green.

**Merge request will contain:** `rector.php` enabling the PHPUnit prepared set, one `rector process` commit if the tool reports changes.

## Comments

### Plan

Batched with tickets 19, 20, 21 on branch `refactor/19-22-guardrails-tooling`.

- **What changes and where:** `rector.php` enables PHPUnit via `withComposerBased(phpunit: true)`, `withPreparedSets(phpunitCodeQuality: true)`, and `withAttributesSets(phpunit: true)`; one `rector process` commit applies remaining findings (dry-run shows PreferPHPUnitThisCallRector on `tests/Unit/Http/RequestTest.php`).
- **Slices:** (1) enable sets in `rector.php`; (2) `rector process` only.
- **Done when:** `docker compose run --rm app php vendor/bin/rector process --dry-run` reports no remaining changes; phpunit + phpstan green.
- **Decisions:** enable composer-based PHPUnit set plus code-quality/attributes helpers — that is Rector 2's PHPUnit suite surface.

### Branch `refactor/19-22-guardrails-tooling`

Prepared for Driver review (local, unmerged; no forge).

Delivers tickets 19 (PHPMD), 20 (coverage floor), 21 (PHPStan deprecation rules), 22 (Rector PHPUnit set) as one Guardrails tooling merge unit.

**Checks (Docker):**
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- phpstan analyse (with deprecation rules) — OK
- phpunit — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- rector process --dry-run — OK
- php-cs-fixer check — zero fixable files

**Merge (after Driver approval):** git checkout main && git merge --ff-only refactor/19-22-guardrails-tooling; set Status done on tickets 19–22 and note merge here.


### Merged

Branch `refactor/19-22-guardrails-tooling` merged into `main` (local ff-only).
