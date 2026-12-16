# Introduce Rector: PHPUnit Set

Status: ready-for-agent
Blocked by: 06, 14

Search words: Rector: PHPUnit Set, Rector

Enable and fully apply Rector's PHPUnit rule set on `tests/Unit` while keeping PHPStan and PHPUnit green.

**Merge request will contain:** `rector.php` enabling the PHPUnit prepared set, one `rector process` commit if the tool reports changes.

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
