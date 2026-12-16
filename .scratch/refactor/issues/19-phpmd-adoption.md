# Introduce PHPMD

Status: claimed
Blocked by:

Search words: PHPMD, phpmd

Adopt PHPMD with committed rulesets, metric limits at today's peaks, and rules taken in up to the first reviewability boundary; keeps complexity from growing without blocking structural work.

**Merge request will contain:** `phpmd/phpmd` dev dependency, `phpmd.xml.dist` with cleancode/codesize/design/naming/unusedcode, ratchet limits, green local run, no baseline file.

## Comments

### Plan

Batched with tickets 20, 21, 22 on branch `refactor/19-22-guardrails-tooling` (larger Guardrails tooling merge unit).

- **What changes and where:** `composer.json` / `composer.lock` add `phpmd/phpmd` ^3.0; new `phpmd.xml.dist` with cleancode, codesize, design, naming, unusedcode over `src/Theater`. Measurement at defaults: zero findings (only `Theater\Http\Request` is in scope; peaks sit under rule defaults, so no Ratchet overrides and no `Not yet:` excludes). No baseline file. No Housekeeping template yet (tracker has no Housekeeping operation — line deferred).
- **Slices:** (1) dependency + `phpmd.xml.dist`.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpmd analyze src/Theater --format text --ruleset phpmd.xml.dist` exits 0; no `phpmd.baseline.xml`.
- **Decisions:** default — analyze `src/Theater` only (tests would trip DepthOfInheritance via PHPUnit\Framework\TestCase); PHPMD 3.x newest major.
