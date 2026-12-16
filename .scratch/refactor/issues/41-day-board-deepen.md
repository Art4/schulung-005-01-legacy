# Deepen DayBoard by splitting the Tagesplan operations

Status: done
Blocked by:

Where: `src/DayBoard.php` — `apply()` (from line 14), the body gathered in ticket 33 from `DispositionController::tagAction`.

Problem: Gastfreigabe, Zusatzbestellung, Ensemble-Mitglied and Aushang / Veröffentlichung still sit in one method. PHPMD at default limits reports cyclomatic complexity 18 on `apply` (threshold 10). The extract moved the seam; the module is still shallow relative to the Tagesplan rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Tagesplan / Veröffentlichung / Zusatzbestellung in Geschäftsregeln) — evidence: `src/DayBoard.php:14`. Continues ticket 33.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 39 and 40 in one merge unit (same Disposition / Besetzung area; larger merge unit).

- **Deepened module:** `DayBoard` — same public job (`apply`), implementation split so Gastfreigabe, Zusatzbestellung, Ensemble-Mitglied and Aushang are named private methods instead of one dense `apply` body.
- **Seam:** `DayBoard::apply(\PDO $db, array $form): int` unchanged; controller delegate unchanged.
- **Interface:** still one public method; private methods are internal seams only; keep private `wahl`.
- **Locality:** keep the class in `src/DayBoard.php`.
- **Tests that survive:** `tests/Integration/Disposition/DayBoardTest.php`.
- **Pin:** existing characterization tests in `DayBoardTest` — aushang; mitglied; controller delegate. Kind: characterization (already on main). Equivalence script not chosen.
- **What changes and where:** private methods on `DayBoard` for (1) Gast, (2) Zusatz, (3) Mitglied, (4) Aushang; `apply` only routes by `op`.
- **Slices (shared with 39 and 40):** see ticket 39.
- **Done when:** same Docker checks as ticket 39; Tagesplan pin cases unchanged; `apply` is an orchestrator.
- **Decisions:** Default — private methods named after Tagesplan ops (`gast`, `zusatz`, `mitglied`, `aushang`). Same merge unit as 39 and 40. BC promise none → public seam unchanged.
- **This merge request:** delivers the whole of tickets 39, 40 and 41.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/39-41-guard-cast-dayboard-deepen` delivers tickets 39, 40 and 41 together.

Tip: `875bb487453df5fd6a826da89dc9c0edcd2f8455`

Pin: existing characterization tests in `RehearsalGuardTest`, `CastChangeTest`, `DayBoardTest` — confirmed green before structure moved.

Change: `RehearsalGuard` splits person and Raum/Übergänge checks into named private methods; `CastChange::apply` routes to `einzelabdeckung` / `stammbesetzung`; `DayBoard::apply` routes to `gast` / `zusatz` / `mitglied` / `aushang`. Public seams unchanged.

Checks (Docker): phpunit OK (19 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK. CastChange / DayBoard method complexity under codesize thresholds at default limits; Guard `assertPersonen` and `collectRaumUndUebergaenge` are orchestrators (leaf Raum/Übergang helpers still dense by domain rules). ExcessiveClassComplexity on Guard rose slightly (method-count effect of the split).

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/39-41-guard-cast-dayboard-deepen`, then set tickets 39–41 `Status: done` and note the merge on each.


### Merged

Branch `refactor/39-41-guard-cast-dayboard-deepen` merged into `main` (local ff-only).
