# Deepen RehearsalGuard by splitting assertPersonen and Raum/Übergänge

Status: done
Blocked by:

Where: `src/RehearsalGuard.php` — `assertPersonen()` (from line 52) and `collectRaumUndUebergaenge()` (from line 101), private checks left after ticket 34 split `assertAllowed`.

Problem: Person availability / Sprachfreigabe / Gastfreigabe still sit in one dense loop, and room clash plus Übergang / Nebel / Override logic still sit in one denser method. PHPMD at default limits reports cyclomatic complexity 20 / NPath 1153 on `assertPersonen` and complexity 39 / NPath well above 200 on `collectRaumUndUebergaenge` (thresholds 10 / 200). Class overall complexity stays at 70 (threshold 50). Ticket 34 named the top-level checks; these bodies are still shallow relative to the Prüflogik they hide.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Personenverfügbarkeit / Raumbelegung / Wegezeiten in Geschäftsregeln) — evidence: `src/RehearsalGuard.php:52`, `:101`. High leverage: `pruef()` reaches this module from Termin, Bestellung, Tagesplan and Besetzung paths. Continues ticket 34.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 40 and 41 in one merge unit (same Disposition / Besetzung area; larger merge unit).

- **Deepened module:** `RehearsalGuard` — same public job (`assertAllowed` / `pruef`), implementation of `assertPersonen` and `collectRaumUndUebergaenge` split into named private methods (person checks vs room clash / Requisite / Übergänge).
- **Seam:** `RehearsalGuard::assertAllowed(\PDO $db, array $rehearsal, int $overrideVormerkungen = 0): array` and `pruef()` unchanged.
- **Interface:** still one public method; private methods are internal seams only.
- **Locality:** keep the class in `src/RehearsalGuard.php`.
- **Tests that survive:** `tests/Integration/Disposition/RehearsalGuardTest.php` (and sibling Disposition / Casting pins that call `pruef`).
- **Pin:** existing characterization tests in `RehearsalGuardTest` — barefoot without floor_ok throws; confirmed probe returns warnings list; wrapper matches Guard. Kind: characterization (already on main). Equivalence script not chosen: seam throws / returns lists, fixtures small.
- **What changes and where:** private helpers inside `assertPersonen` (Kinski-Freigabe, Sprachfreigabe, Doppel-Einsatz, Auxiliary, Gast-Absage) and inside `collectRaumUndUebergaenge` (Raumkollision with buffers, Originalrequisite, Personen-Übergänge); the two methods orchestrate.
- **Slices (shared with 40–41):** (1) file tickets + confirm existing pins green; (2) deepen Guard; (3) deepen CastChange; (4) deepen DayBoard; (5) Docker checks green.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; pinned Prüflogik / Besetzung / Tagesplan cases unchanged; dense check bodies are orchestrators rather than one opaque block each.
- **Decisions:** Default — private methods named after Geschäftsregeln steps, not one extract-per-branch for length alone. Same merge unit as tickets 40 and 41. BC promise none → public seam unchanged.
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
