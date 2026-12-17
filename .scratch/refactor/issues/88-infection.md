# Introduce Infection

Status: done
Blocked by:

Search words: Infection, infection

Add Infection so the project can judge tests by the faults they catch, not only by the lines they reach. Infection plants small code changes (mutants) and runs the tests that cover them; a mutant no test notices escaped. Prerequisites are in place: PHPUnit, coverage floor at 100 %, coverage metadata required and strict, coverage complete. CI Runner is declined, so a local full run that meets the configured minimum fulfils adoption.

**Merge request will contain:** `infection/infection` as a Composer dev dependency; an Infection config with `testFramework` set to PHPUnit, a readable log (`logs.json` or `logs.text`), and `minMsi` / `minCoveredMsi` set from the first full local run; documentation of the Docker command (Xdebug coverage mode, same driver as the coverage floor) in `tests/README.md`. No CI job (ticket 01 wontfix).

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** add `infection/infection` via Composer Docker image (`composer:2` mounting the repo); commit `infection.json5.dist` with `testFramework: "phpunit"`, source `src/Theater`, `logs.json` + `logs.text` under `var/infection/` (already gitignored via `/var/`), and `minMsi` / `minCoveredMsi` set from the first full local run; document the Docker Infection command with `XDEBUG_MODE=coverage` in `tests/README.md`; add the Infection Housekeeping line to `docs/refactoring/housekeeping-template.md`. No CI job (ticket 01 wontfix). No business-logic or URL changes.
- **Slices:** (1) Composer require `infection/infection` + lockfile; (2) config + first full Infection run + set minima from measured MSI / covered MSI + README + Housekeeping template line.
- **Done when:** `infection/infection` is in `composer.json` require-dev; `infection.json5.dist` exists with PHPUnit framework, readable logs, and minima from the measured full run; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0 meeting those minima; `tests/README.md` documents the command.
- **Decisions:** use Xdebug coverage mode (same as the coverage floor — PCOV was unusable on PHP 8.5 here); minima ratchet starts at the first full run's scores and only rises later; fixing escaped mutants is out of this Stage's merge scope and stays for a follow-up once the first log exists (goal: introduce Infection, then fix escapes). Size: one adoption merge unit, reviewable.

### Branch `refactor/88-introduce-infection`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `3ccfa47`.

Delivers ticket 88 (Introduce Infection): `infection/infection` ^0.35, `infection.json5.dist` with PHPUnit, json/text logs under `var/infection/`, `minMsi`/`minCoveredMsi` **72.94** from the first full local run (1519 mutants; MSI 72.94%; 411 escaped), README Docker command with `XDEBUG_MODE=coverage`, Housekeeping template Infection re-measure line. No CI (ticket 01 wontfix).

**Checks (Docker):**
- infection (XDEBUG_MODE=coverage) — exit 0 at min 72.94
- phpunit — OK (197 tests)
- phpstan analyse — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/88-introduce-infection`; set Status done on ticket 88 and note merge here.

### Merged

<!-- continuous-refactoring:comment -->
Branch `refactor/88-introduce-infection` ff-merged into `main` at `c1e7b8d` (Driver reviewed mergeable). Feature branch deleted. Infection on main: `infection/infection` ^0.35, `infection.json5.dist` minMsi/minCoveredMsi 72.94. Status set to done; ticket 89 unblocked.
