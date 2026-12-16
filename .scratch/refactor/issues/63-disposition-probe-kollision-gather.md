# Gather Zusatz Probe-Kollision behind DispositionPersonConstraints

Status: done
Blocked by:

Where: `src/DayBoard.php` — private `assertKeineProbeKollision` (from line 93). Ticket 61 gathered Gast-Absage and Auxiliary overlap into `DispositionPersonConstraints`; DayBoard still scans `nummern` for person–Probe overlap when booking a Zusatzbestellung.

Problem: Person-time overlap rules for Tagesplan Zusatz are one domain concern with the Absage / Auxiliary checks, but Probe collision still lives only on DayBoard. A change to how Zusatz may overlap a Probe’s Einsätze means editing the Tagesplan module instead of the person-constraints module both edges should share. Continues ticket 61.

Signal: Missing locality (Probe overlap for Zusatz apart from Absage / Auxiliary on `DispositionPersonConstraints`) and Domain criticality (Zusatzbestellung / person windows in Geschäftsregeln). Leverage: Tagesplan `zusatz` path; low risk — move the scan behind the existing module, DayBoard keeps calling through it.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 64 and 65 in one merge unit (same leftover Disposition / Casting surface; larger merge unit).

- **Deepened modules:** (1) `DispositionPersonConstraints` — one job: person-time overlap rules; add Probe–Zusatz collision formerly private on `DayBoard`. (2) `DispositionSupport` — Kalender / Zeit plus `band` / `schnitt` gathered from `DispositionHelpers`. (3) `CastRoleOrm` in `src/CastRoleOrm.php` — `Rolle` and `MiniOrm` moved out of `casting.php`; `BesetzungController` stays thin HTTP.
- **Seam:** `DispositionPersonConstraints` public methods (existing + new Probe overlap); `DispositionSupport::band` / `schnitt`; `MiniOrm::rolle` / `save` unchanged for `CastChange`.
- **Interface:** Constraints gains one public Probe-collision helper DayBoard calls; Support exposes band/schnitt; CastRoleOrm exposes Rolle + MiniOrm; Helpers keeps aufruf/nummern/np only.
- **Locality:** Absage / Auxiliary / Probe–Zusatz overlap stay on Constraints; time-window math with Support’s z/zeitraum; Rolle persistence beside CastChange. Procedural wrappers in `dispo.php` stay put.
- **Tests that survive:** `DayBoardTest`, `DispositionPersonConstraintsTest`, `DispositionSupportTest`, `DispositionHelpersTest`, `CastChangeTest`. New: Constraints Probe-collision pin; Support band/schnitt wrapper match; MiniOrm load/save pin (or CastChange covers via existing).
- **Pin:** (1) existing characterization above — run green before structure moves. (2) new Constraints test — person on a Probe via nummern overlaps Zusatzfenster → collision reported; non-overlap → none. (3) Support band/schnitt match former Helpers/wrappers. Kind: characterization. Equivalence script not chosen: small pure moves / no dual implementation.
- **What changes and where:** extend Constraints + DayBoard call; move band/schnitt to Support, update Helpers internals and dispo wrappers; add CastRoleOrm, slim casting.php; update requires/tests.
- **Slices:** (1) pin Probe collision + band/schnitt + MiniOrm (or extend existing); (2) gather Probe collision; (3) gather band/schnitt; (4) gather Rolle/MiniOrm; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; DayBoard no longer holds Probe–nummern scan body; Helpers no longer carries band/schnitt; casting.php no longer defines Rolle/MiniOrm.
- **Decisions:** Default — `CastRoleOrm.php` transitional beside CastChange (same pattern as tickets 42–62), not a full Theater\ move yet. Default — `overlappingProbe` (or similarly named) on Constraints returning bool or colliding title, DayBoard throws DispoFehler. Same merge unit for 63–65. BC promise none → Zusatz / Kalender / Besetzung behaviour stay identical. Principle weighed: locality — what changes together lives together; technique: gather behind existing / sibling modules.
- **This merge request:** delivers the whole of tickets 63, 64 and 65.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/63-65-disposition-cast-gather` delivers tickets 63, 64 and 65 together.

Tip: `3f621156755f1d9254699bad878b48a73c30563f` (structure tip; use git rev-parse)

See ticket 63 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/63-65-disposition-cast-gather, then set tickets 63-65 Status: done.

### Merged

Branch `refactor/63-65-disposition-cast-gather` merged into `main` (local ff-only).
