# Gather Proben-Prüflogik behind one Disposition module

Status: done
Blocked by:

Where: `src/dispo.php` — especially `pruef()` (from line 170), plus the helpers it leans on (`nummern`, `band`, `schnitt`, `raum`, `sprache`, `np`, overlap and transition loops). Callers today are `DispositionController` in `src/mvc.php`.

Problem: Confirmation, room occupancy, person availability and transition rules from `docs/geschaeftsregeln.md` are one long procedural function mixed with SQL and short names. PHPMD at default limits reports cyclomatic complexity 67 and excessive length on `pruef()`; `nummern()` is complexity 23. Changing one Geschäftsregel means reading the whole block. Nothing under `tests/` reaches this code (coverage only includes `src/Theater`).

Signal: Domain criticality (core booking path for Bestätigung / Raumbelegung / Personenverfügbarkeit) plus Understandability (PHPMD complexity on `pruef` / `nummern`) and Untested — evidence: `src/dispo.php:170`, PHPMD codesize at default limits, `phpunit.xml.dist` source include `src/Theater` only.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **Deepened module:** `RehearsalGuard` in `src/RehearsalGuard.php` — one job: run the Proben-Prüflogik that lived in `pruef()` (Bestätigung, Raumbelegung, Personenverfügbarkeit, Übergangszeiten) and return displaced Vormerkungen or throw `DispoFehler`.
- **Seam:** `RehearsalGuard::assertAllowed(\PDO $db, array $rehearsal, int $overrideVormerkungen = 0): array` — same inputs/outputs as `pruef($d, $r, $ok)`.
- **Interface:** that one public method; helpers remain the existing procedural functions called from the module for this merge request.
- **Locality:** move the body of `pruef()` into the class; leave `function pruef(...)` in `src/dispo.php` as a one-line wrapper so `mvc.php` / `casting.php` keep calling `pruef`. Do not move `nummern` / `pausen` yet.
- **Tests that survive:** none today. New characterization tests at the seam (via the `pruef` wrapper).
- **Pin:** characterization tests on a temporary SQLite DB loaded from `src/schema.sql` with minimal rows — at least: (1) confirmed barefoot rehearsal without `floor_ok` throws the Bodenfreigabe message; (2) a simple Vormerkung with no slots returns `[]`. Kind: characterization. Equivalence script not chosen: seam returns arrays / throws, and fixtures are small enough for direct asserts.
- **What changes and where:** add `src/RehearsalGuard.php`; slim `pruef` in `src/dispo.php`; add `tests/Integration/Disposition/RehearsalGuardTest.php`; register Integration testsuite in `phpunit.xml.dist` and PSR-4 for `tests/Integration/`.
- **Slices:** (1) pin + extract into `RehearsalGuard` with wrapper; (2) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned `pruef` cases unchanged.
- **Decisions:** Default — place the module beside `modern.php` / `RaumplanService` (non-`Theater\` transitional class) so PHPStan level 10 and PHPMD on `src/Theater` stay green without typing the whole procedural helper graph in this merge request. Moving under `Theater\Disposition` later is a separate slice once helpers are typed or stubbed.
- **This merge request:** delivers the whole ticket (extract + pin + wrapper).

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Branch refactor/30-disposition-pruef-module delivers the whole ticket.

Pin: characterization tests in tests/Integration/Disposition/RehearsalGuardTest.php (Vormerkung OK; barefoot without floor_ok blocked; wrapper equals Guard).

Change: src/RehearsalGuard.php holds the former pruef body; pruef() is a one-line wrapper; src/index.php requires the new class.

Checks (Docker): phpunit OK (4 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Merge after Driver approval: git checkout main && git merge --ff-only refactor/30-disposition-pruef-module, then set ticket 30 Status done and note the merge here. Tickets 31 and 32 stay open for later runs.

### Merged

Branch `refactor/30-disposition-pruef-module` merged into `main` (local ff-only).
