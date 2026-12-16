# Gather publication and slot ensemble names behind DispositionList

Status: done
Blocked by:

Where: `src/dispo-view.php` — lines 19 and 73–75. After tickets 54 and 60 moved Proben / lookups / Zusatzbestellung / Ensemble into `DispositionList::load`, the Disposition template still runs a live `publication` query and resolves Ensemble Bestellung names via `aufruf` + `personName` inside the HTML.

Problem: The list view model is almost complete, but whether the Tagesplan already hangs and which names appear under Ensemble slots still live in the template. A change to those reads forces editing markup instead of the named load module. Continues tickets 54 and 60.

Signal: Missing locality (template still reaches the DB and Bestellung helpers) and heat (`src/dispo-view.php` — 9 of the last 300 commits). Domain criticality: Disposition is the main Proben overview. Low risk: extend `DispositionList::load` with a `published` flag and per-slot name lists; the view only renders.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 67 and 68 in one merge unit (leftover Disposition / Besetzung template reads plus DayBoard Aushang deepen; larger merge unit).

- **Deepened / gathered modules:** (1) `DispositionList` — same public job (`load`); add `published` (Tagesplan already hangs) and per-slot `member_names` for Ensemble Bestellungen formerly resolved in `dispo-view.php` via `one` / `aufruf` / `personName`. (2) `BesetzungList` — same public job (`load`); add `probeLanguage` formerly from `sprache($d, $probe)` in `casting-view.php`. (3) `DayBoard` — same public job (`apply`); `aushang` split into named private helpers for duplicate-Aushang guard, publication insert, and confirmed-Proben publish/freeze/journal.
- **Seam:** `DispositionList::load`; `BesetzungList::load`; `DayBoard::apply` / `aushang` path. Observable HTML strings and SQL outcomes unchanged.
- **Interface:** `load` return arrays gain the fields above; `apply` unchanged. Views consume precomputed values only.
- **Locality:** residual Disposition / Besetzung reads leave the templates; Aushang steps stay inside DayBoard. Controllers and procedural wrappers stay.
- **Tests that survive:** `DispositionListTest`, `BesetzungListTest`, `DayBoardTest` (incl. aushang). Extended list pins for `published` / `member_names` / `probeLanguage`.
- **Pin:** existing DayBoard aushang characterization; extend DispositionListTest — unpublished day → `published` false, with `publication` row → true; with Ensemble slot + member → `member_names` holds person names. Extend BesetzungListTest — selected Probe → `probeLanguage` matches production language when Probe language empty. Kind: characterization. Equivalence script not chosen: structured arrays / same fixtures.
- **What changes and where:** extend `DispositionList::load` + slim `dispo-view.php`; extend `BesetzungList::load` + slim `casting-view.php`; deepen `DayBoard::aushang`; update tests.
- **Slices:** (1) pin extensions green on code as it stands; (2) gather DispositionList fields + view; (3) gather BesetzungList language + view; (4) deepen DayBoard aushang; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; `dispo-view.php` / `casting-view.php` hold no DB / sprache / aufruf / personName calls for these fields; aushang body is named helpers.
- **Decisions:** Default — keep transitional non-`Theater\` modules (same pattern as tickets 54–65). Default — private helpers on DayBoard; extend existing list modules rather than new types. BC promise none → HTML and SQL outcomes stay identical. Principle weighed: reader load — templates only render; technique: gather + deepen private bodies.
- **This merge request:** delivers the whole of tickets 66, 67 and 68.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/66-68-list-aushang` delivers tickets 66, 67 and 68 together.

Tip: `c1be99492e65e22ea63f2ed7873e7522228dd9e8` (rework tip after Driver request-changes; use git rev-parse)

Pin: DispositionListTest publication/troupe names; BesetzungListTest probeLanguage; DayBoardTest aushang — green before structure moved.

Change: DispositionList `published` + `member_names`; BesetzungList `probeLanguage`; DayBoard aushang split into named helpers; templates only render. Rework: `dispo-view.php` keeps `if ($s['troupe']):` so empty Ensemble aufruf still emits `<br><small></small>` (identical HTML to main).

Checks (Docker): phpunit OK; phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/66-68-list-aushang`, then set tickets 66–68 `Status: done`.

### Merged

Branch `refactor/66-68-list-aushang` merged into `main` (local ff-only).
