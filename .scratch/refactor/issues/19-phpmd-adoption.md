# Introduce PHPMD

Status: ready-for-agent
Blocked by:

Search words: PHPMD, phpmd

Adopt PHPMD with committed rulesets, metric limits at today's peaks, and rules taken in up to the first reviewability boundary; keeps complexity from growing without blocking structural work.

**Merge request will contain:** `phpmd/phpmd` dev dependency, `phpmd.xml.dist` with cleancode/codesize/design/naming/unusedcode, ratchet limits, green local run, no baseline file.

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
