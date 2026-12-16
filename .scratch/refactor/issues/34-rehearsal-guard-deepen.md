# Deepen RehearsalGuard by splitting the Prüflogik checks

Status: done
Blocked by:

Where: `src/RehearsalGuard.php` — `assertAllowed()` (from line 16), the body gathered in ticket 30 from `pruef()`.

Problem: Bestätigung, Raumbelegung, Personenverfügbarkeit and Übergangszeiten still sit in one method. PHPMD at default limits reports class complexity 67 and cyclomatic complexity 67 on `assertAllowed` (thresholds 50 / 10), with excessive method length. The gather moved the seam; the module is still shallow relative to the rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (core booking Prüflogik) — evidence: `src/RehearsalGuard.php:9` / `:16`. Continues ticket 30.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with ticket 35 in one merge unit (helpers gathered first, then this deepen on the same branch).

- **Deepened module:** `RehearsalGuard` — same public job (`assertAllowed`), implementation split so Bestätigung, Personenverfügbarkeit, and Raumbelegung/Übergangszeiten are named private methods instead of one 140-line body.
- **Seam:** `RehearsalGuard::assertAllowed(\PDO $db, array $rehearsal, int $overrideVormerkungen = 0): array` unchanged; `pruef()` wrapper unchanged.
- **Interface:** still one public method; private methods are internal seams only.
- **Locality:** keep Guard in `src/RehearsalGuard.php`; after ticket 35, slot/time helpers live in `DispositionHelpers` (still reached via existing wrappers from the Guard).
- **Tests that survive:** `tests/Integration/Disposition/RehearsalGuardTest.php` (and new helper pins from 35). No rewrite of the Guard pin.
- **Pin:** existing characterization tests in `RehearsalGuardTest` — Vormerkung OK; barefoot without floor_ok blocked; wrapper equals Guard. Kind: characterization (already on main). Equivalence script not chosen.
- **What changes and where:** private methods on `RehearsalGuard` for (1) Bestätigung prerequisites, (2) person-slot checks, (3) other-rehearsal room / photo / transition checks; `assertAllowed` only orchestrates.
- **Slices (shared with 35):** (1) pin; (2) extract `DispositionHelpers`; (3) split Guard methods; (4) Docker checks green.
- **Done when:** same Docker checks as ticket 35; Guard pin cases unchanged; `assertAllowed` is an orchestrator (PHPMD-style complexity no longer concentrated in one method body).
- **Decisions:** Default — private methods named after Geschäftsregeln groups (Bestätigung / Personen / RaumUndUebergaenge), not one extract-per-block for length alone. Same merge unit as ticket 35.
- **This merge request:** delivers the whole of tickets 34 and 35.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/34-35-disposition-helpers-guard` delivers tickets 34 and 35 together.

Pin: existing `RehearsalGuardTest` plus new helper pins on the same branch (helper pin committed before structure moved).

Change: `assertAllowed` orchestrates `assertBestaetigung`, `assertPersonen`, and `collectRaumUndUebergaenge`; helpers live in `DispositionHelpers` behind wrappers (ticket 35).

Checks (Docker): phpunit OK (19 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; coverage floor still 100 percent on src/Theater.

Review notes: Raumbelegung and Übergangszeiten stay in one private method because the original loop interleaves them; splitting further would raise reader load without a clearer seam.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/34-35-disposition-helpers-guard`, then set tickets 34 and 35 `Status: done` and note the merge.


### Merged

Branch `refactor/34-35-disposition-helpers-guard` merged into `main` (local ff-only).
