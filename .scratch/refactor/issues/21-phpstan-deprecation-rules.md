# Introduce PHPStan Deprecation Rules

Status: ready-for-agent
Blocked by: 17

Search words: PHPStan Deprecation Rules, PHPStan

Enable PHPStan's deprecation rules extension on the current config so deprecated PHP and library APIs surface before upgrades.

**Merge request will contain:** deprecation ruleset include in `phpstan.neon`, dependency if required, green `phpstan analyse`.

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
