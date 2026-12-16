# Deepen RehearsalGuard by splitting Raumkollision and Personenübergänge

Status: done
Blocked by:

Where: `src/RehearsalGuard.php` — `assertRaumKollision()` (from line 193) and `assertPersonenUebergaenge()` (from line 253), the dense checks left after ticket 39 split `collectRaumUndUebergaenge` into named private methods.

Problem: Room clash (setup/fog padding, Vormerkung override) and person transition times (building/public passage, admission windows, Klaus Kinski Rest) still sit in two opaque private methods. PHPMD at default limits reports class complexity 79 (threshold 50) and cyclomatic complexity 17 / NPath 640 and 258 on those two methods (thresholds 10 / 200). Ticket 39 named the top-level collect split; these bodies are still shallow relative to the Raumplan / Übergang rules they hide.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Raumbelegung / Übergangszeiten in Geschäftsregeln) — evidence: `src/RehearsalGuard.php:193`, `:253`. Continues ticket 39. Hot spot in disposition Prüflogik; called via `pruef` from booking paths.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 45, 46 and 47 in one merge unit (same Disposition leftover surface; larger merge unit).

- **Deepened modules:** (1) `RehearsalGuard` — same public job (`assertAllowed` via `pruef`), implementation of `assertRaumKollision` and `assertPersonenUebergaenge` split into named private methods (padding / same-setup adjustment / overlap+override vs building/passage/admission gap / Kinski Rest). (2) `DispositionPausen` in `src/DispositionPausen.php` — one job: day pause warnings that lived in `DispositionHelpers::pausen` (+ `pausenFensterSammeln` / `pausenLueckenPruefen`); Helpers keeps `nummern` and short helpers. (3) `DispositionWahl` in `src/DispositionWahl.php` — one job: foreign-key selection check formerly copied as `wahl` on Scheduler / Call / DayBoard / DispositionController.
- **Seam:** `pruef` / `RehearsalGuard::assertAllowed`; `pausen()` wrapper and Helpers public surface except `pausen` moves; `DispositionWahl::wahl(PDO, string, mixed): ?int` with controller/public callers routing through it. Observable HTTP and SQL outcomes unchanged.
- **Interface:** Guard public methods unchanged; Helpers lose public `pausen` (wrapper uses `DispositionPausen`); `DispositionWahl` exposes one `wahl`; controller `wahl` becomes a one-line delegate.
- **Locality:** Guard stays in `src/RehearsalGuard.php`; new classes beside other Disposition transitional modules; `dispo.php` keeps wrappers; require new files from `dispo.php` / `index.php` as needed.
- **Tests that survive:** `RehearsalGuardTest`, `DispositionHelpersTest` (update pausen call to new module or wrapper), Scheduler / Call / DayBoard pins. New class pin for `DispositionWahl` and `DispositionPausen`.
- **Pin:** existing Guard / Helpers / Scheduler / Call / DayBoard characterization — run green before structure moves. Add: (1) `DispositionPausen::pausen` quiet day `[]` and wrapper match; (2) `DispositionWahl::wahl` empty→null, known id→id, missing→DispoFehler. Kind: characterization. Equivalence script not chosen: small return values / exceptions.
- **What changes and where:** private helpers inside Guard room/transition methods; extract pausen body to `DispositionPausen`; add `DispositionWahl` and replace four copies; slim Helpers; update tests and requires.
- **Slices:** (1) pin Wahl + Pausen (and keep existing pins green); (2) extract `DispositionPausen` + wrapper; (3) deepen Guard room/transition privates; (4) gather `DispositionWahl` + replace copies; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; Guard method CC/NPath for the two methods under default codesize thresholds where practical; Helpers no longer carries `pausen`; one `wahl` implementation.
- **Decisions:** Default — private methods on Guard (same pattern as tickets 38–44), not a new public clash type yet; class Excess on Guard may stay elevated until a later extract. Default — `DispositionPausen` / `DispositionWahl` as transitional non-`Theater\` classes beside Helpers. Same merge unit for 45–47. BC promise none → wrappers and controller `wahl` stay as thin delegates.
- **This merge request:** delivers the whole of tickets 45, 46 and 47.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/45-47-disposition-deepen-gather` delivers tickets 45, 46 and 47 together.

Tip: `934ecaaaef15206169b8d1960d0a9456217322b7`

Pin: `DispositionWahlTest` / `DispositionPausenTest` committed before callers moved. Existing Guard / Helpers / Scheduler / Call / DayBoard pins stayed green.

Change: `RehearsalGuard` room/transition checks orchestrate named private helpers; `DispositionPausen` holds day pause warnings; `DispositionWahl` holds the shared selection check; `dispo.php` / controller keep thin wrappers.

Checks (Docker): phpunit OK (33 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. PHPMD codesize at default limits no longer flags Guard `assertRaumKollision` / `assertPersonenUebergaenge` or Helpers ExcessiveClassComplexity.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/45-47-disposition-deepen-gather`, then set tickets 45–47 `Status: done` and note the merge on each. Housekeeping 29 stays open (due 2026-12-23).


### Merged

Branch `refactor/45-47-disposition-deepen-gather` merged into `main` (local ff-only).
