# Housekeeping 2026-12-16

Status: done
Blocked by:

Due: 2026-12-16
Template: docs/refactoring/housekeeping-template.md

Recurring maintenance for this project. One Housekeeping ticket is always open. Ideas for a refactoring are left on it as comments.

## Tasks

- [x] Scan the Git history for committed secrets: the whole history the first time, afterwards the commits added since the previous Housekeeping ticket's scan. Note the commit scanned up to. — scanned up to `f4ed045` (2026-12-16) with gitleaks over all commits; 0 findings.
- [x] Re-check the project's quality tooling: is every tool set up so far still in place and running, and is there a further one to set up? File a ticket for each gap. — EditorConfig, Composer, PHP CS Fixer, PHPUnit, PHPStan (level 10 + deprecation rules), Rector, PHPMD, coverage floor all present and green in Docker; Safety Net and Guardrails still complete; no gaps filed. Available on request (not asked): Infection, Semgrep (OWASP Top 10), Secret Detection, BC promise, Psalm Taint Analysis.
- [x] Audit the third-party dependencies for known vulnerabilities with `composer audit` and update each one with an advisory to a patched version. — `composer audit` (composer:2 image): no advisories.
- [x] Run `composer update` and record the output. — upgraded `composer/semver` 3.6.1 → 3.6.2; lockfile committed.
- [x] After `composer update`, check whether a newer PER-CS set exists than the one `.php-cs-fixer.dist.php` pins (`vendor/bin/php-cs-fixer list-sets`). If there is one, switch to it, measure, and mark each rule that newly reports findings as `false` with `Not yet:` and its file count — config only, no hand-edited PHP. — still on `@PER-CS3x0`; no newer PER-CS revision in list-sets.
- [x] Re-measure PHPMD metrics. For each metric rule whose peak is below its limit, lower the limit to that peak and update the comment (config only). After `composer update`, run PHPMD and handle rules a new version added to the sets in use. — defaults only (no ratchet overrides); `phpmd analyze src/Theater` exit 0; no new rules to handle.
- [x] After any dependency update, re-run PHPStan and fix newly surfaced deprecation warnings in scope. — `phpstan analyse` OK; no new deprecations.
- [x] Create the next Housekeeping ticket from `docs/refactoring/housekeeping-template.md`, due one week from today. — created `.scratch/refactor/issues/29-housekeeping-2026-12-23.md` (Due: 2026-12-23).

## Comments

### Branch `refactor/28-housekeeping-setup`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge).

Delivers ticket 28 (first Housekeeping cycle): mechanism setup (template + tracker **Housekeeping** operation) plus the cycle's `composer update` lockfile bump. Next ticket 29 is open and due 2026-12-23.

**Checks (Docker):**
- phpunit — OK
- phpstan analyse — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --format text --ruleset phpmd.xml.dist — OK
- composer audit (composer:2) — no advisories
- gitleaks detect (git history) — no leaks

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/28-housekeeping-setup`, then set ticket 28 `Status: done` and note the merge commit here.

### Merged

Branch `refactor/28-housekeeping-setup` merged into `main` (local ff-only).
