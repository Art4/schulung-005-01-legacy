# Gather Disposition list loading behind one read module

Status: done
Blocked by:

Where: `src/mvc.php` — `DispositionController::listeAction` from line 12. It still loads Proben rows, the selected Termin, Personen / Räume / Produktionen / Requisiten, Slots, Rollen, offene Gast-Holds and Pausenhinweise, then renders `dispo-view.php`. Tickets 31 and 33 left this action on the controller on purpose while Termin / Bestellung / Tagesplan moved out.

Problem: The Disposition write edge is already thin delegates; the read path for the same screen still bags every lookup in the controller. A change to which rows the list needs, or how Pausenhinweise are attached, forces reading the HTTP controller instead of a named load module. What changes together with the Disposition list lives apart from the modules that already own Termin / Bestellung / Tagesplan writes.

Signal: Missing locality (list queries still on the controller after write extracts) and Heat — `mvc.php` appears in 15 of the last 200 commits (highest among `src/`). Deferred note on tickets 31 and 33. Domain criticality: the Disposition list is the main Proben overview.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 55 and 56 in one merge unit (same Disposition / Brett read surface; larger merge unit).

- **Deepened modules:** (1) `DispositionList` in `src/DispositionList.php` — one job: load the Disposition list view model formerly inline in `DispositionController::listeAction` (Proben rows, selected Termin, lookup lists, slots, roles, Gast-Holds, Pausenhinweise); controller keeps `listeAction` as load + render. (2) `BrettBoard` in `src/BrettBoard.php` — one job: open the Brett SQLite3 read, load publication + Proben rows, compute Nachtrag status labels and Bestellung name lists formerly inline in `brett.php`; the script stays the HTML view. (3) `DayBoard` — same public job (`apply`); `zusatz` split into named private helpers for person/Zeitfenster, Gast-Absage, Probe-overlap, auxiliary-overlap and insert.
- **Seam:** `DispositionList::load(PDO, string $day, int $id): array`; `BrettBoard::load(string $dbPath, string $day): array` with `published` + `rows` (each row carries `state` and `names`); `DayBoard::apply` unchanged.
- **Interface:** each new type exposes one public `load` / DayBoard keeps one public `apply`; private helpers are internal seams only.
- **Locality:** list queries leave the controller; Brett query/status leave the markup script; Zusatz collision rules stay inside DayBoard. Procedural wrappers and `dispo-view.php` stay put. Keep Brett on SQLite3 (same client as today) — do not switch to PDO in this unit.
- **Tests that survive:** `DayBoardTest`, `AppFrontTest`, other Disposition pins. New: `DispositionListTest`, `BrettBoardTest`; extend DayBoard pin for Zusatz collision paths where cheap.
- **Pin:** (1) existing DayBoard / AppFront characterization — green before structure moves. (2) new `DispositionList::load` on empty day returns empty `rows` and lookup arrays; with one Probe returns it in `rows`. (3) new `BrettBoard::load` — unpublished day → `published` false; confirmed Probe gets base status text; Nachtrag · Neu when published and live `B` without published row. Kind: characterization. Equivalence script not chosen: structured arrays / no dual implementation.
- **What changes and where:** add `DispositionList` + slim `listeAction`; add `BrettBoard` + slim `brett.php`; deepen `DayBoard::zusatz`; require new files from `index.php` / `dispo.php` as needed; add tests.
- **Slices:** (1) pin DispositionList + BrettBoard (+ keep DayBoard green); (2) extract `DispositionList` + controller delegate; (3) extract `BrettBoard` + thin `brett.php`; (4) deepen DayBoard `zusatz`; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; `listeAction` no longer holds the query block; `brett.php` no longer opens SQLite3 or computes Nachtrag labels; `zusatz` body is an orchestrator of named helpers.
- **Decisions:** Default — transitional non-`Theater\` classes beside other Disposition modules (same pattern as tickets 42–53), not a full Theater\ move yet. Default — Brett keeps SQLite3 via `theaterFile()` path (behaviour pin; PDO migration is out of scope). Same merge unit for 54–56. BC promise none → HTML and SQL outcomes stay identical. Principle weighed: reader load — named load modules over controller/script bags; technique: extract module + deepen private bodies.
- **This merge request:** delivers the whole of tickets 54, 55 and 56.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/54-56-list-brett-dayboard` delivers tickets 54, 55 and 56 together.

Tip: `1c30fe9585134a4fe7396efb7c8f5bc0345fb668` (structure commit; use git rev-parse)

**Checks (Docker):** phpunit OK (44 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. PHPMD codesize at default limits no longer flags the new BrettBoard helpers; seed.php spielwoche/spielbetrieb remain the only codesize hits (out of scope).

**Review:** Spec matches plan (DispositionList + BrettBoard extracts, DayBoard zusatz deepen). Standards: reader load down on listeAction / brett.php / zusatz; `extract()` in listeAction kept as the thinnest wire to `dispo-view.php` locals.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/54-56-list-brett-dayboard`, then set tickets 54–56 `Status: done`.

### Merged

Branch `refactor/54-56-list-brett-dayboard` merged into `main` (local ff-only).
