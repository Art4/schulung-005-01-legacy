# Introduce Test Coverage Floor

Status: ready-for-agent
Blocked by: 06

Search words: Test Coverage Floor, coverage-floor

Wire PHPUnit coverage reporting and commit a `.coverage-floor` ratchet so test coverage cannot slip unnoticed.

**Merge request will contain:** coverage config in `phpunit.xml.dist`, initial `.coverage-floor` from measured line coverage on `src/Theater` and `tests/Unit`, documented Docker command to reproduce.

### Branch 

Prepared for Driver review (local, unmerged; no forge). HEAD .

Delivers tickets 19 (PHPMD), 20 (coverage floor), 21 (PHPStan deprecation rules), 22 (Rector PHPUnit set) as one Guardrails tooling merge unit.

**Checks (Docker):**
-  — OK
-  (with deprecation rules) — OK
-  — OK
- coverage with  — Lines 100%,  = 100
-  — OK
-  — zero fixable files

**Merge (after Driver approval):** ; set Status done on tickets 19–22 and note merge here.
