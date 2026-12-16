# Introduce Test Coverage Floor

Status: done
Blocked by: 06

Search words: Test Coverage Floor, coverage-floor

Wire PHPUnit coverage reporting and commit a `.coverage-floor` ratchet so test coverage cannot slip unnoticed.

**Merge request will contain:** coverage config in `phpunit.xml.dist`, initial `.coverage-floor` from measured line coverage on `src/Theater` and `tests/Unit`, documented Docker command to reproduce.

## Comments

### Plan

Batched with tickets 19, 21, 22 on branch `refactor/19-22-guardrails-tooling`.

- **What changes and where:** Dockerfile installs PCOV; `phpunit.xml.dist` gains `<source>` include for `src/Theater` (PHPUnit 11 coverage); commit `.coverage-floor` from the first measured line coverage; document the Docker coverage command in `tests/README.md`. No CI (ticket 01 wontfix) — local adoption fulfils the Stage.
- **Slices:** (1) PCOV in Dockerfile; (2) phpunit coverage config + measure floor + README.
- **Done when:** coverage-enabled PHPUnit run writes Clover and exits 0; `.coverage-floor` holds the measured percentage; `tests/README.md` documents the command.
- **Decisions:** use Xdebug coverage mode instead of PCOV — PCOV 1.0.12 on PHP 8.5 reported 0% line hits for executed `Theater\Http\Request` code in this image; Xdebug measures correctly.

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
