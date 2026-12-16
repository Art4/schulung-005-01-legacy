# Gather Sprachfreigabe behind DispositionSupport

Status: done
Blocked by:

Where: identical `qual` Sprachfreigabe lookups in `src/RehearsalGuard.php` (`assertRollenSprachfreigabe`, from line 92), `src/CastChange.php` (`einzelabdeckungCoverSchreiben`, from line 66, and `kuenftigeProbenNachStammbesetzung`, from line 168). `DispositionSupport` already owns `sprache()` (Probe vs Produktion language).

Problem: Geschäftsregel 10 (Rollen brauchen Sprachfreigabe für die Probensprache) is checked with the same SQL in three places. Changing who qualifies or which language applies means editing Guard and CastChange the same way. The language resolution already lives on Support; the freigabe lookup belongs with it. Continues tickets 39, 40, 57 and 71.

Signal: Missing locality (Sprachfreigabe policy lives apart from `sprache`). Heat: `RehearsalGuard` 6 / `CastChange` 5 of the last 300 commits. Domain criticality: rule 10 in `docs/geschaeftsregeln.md`. Low risk: one Support method; callers become one-liners. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 73 and 74 in one merge unit (Sprachfreigabe locality + Absage deepen + Disposition view partials; prefer larger merge units). This merge request delivers the whole of tickets 72, 73 and 74.

- **Deepened / gathered modules:** (1) `DispositionSupport` — one job remains Kalender / Lookups / Sprache; gains `hatSprachfreigabe(PDO, person, role, lang): bool` for the duplicated `qual` lookup from `RehearsalGuard::assertRollenSprachfreigabe` and `CastChange` (Einzelabdeckung cover + Stammbesetzung future Proben). Callers keep their distinct DispoFehler messages. (2) `DispositionLifecycle` — same public `raus` / `freigabe`; `raus` splits into named private helpers (status flip, Gast-Holds on confirmed Probe, Cover/frozen_role snapshot, then journal). (3) Disposition view — `dispo-view.php` becomes an orchestrator that `require`s named section partials (Probenliste/Aushang, Termin, Bestellungen, Gastabsagen, Zusatzbestellung, Ensemble); HTML byte-identical.
- **Seam:** `DispositionSupport` public methods; `DispositionLifecycle::raus` / `freigabe`; `DispositionController::listeAction` → rendered Disposition HTML. Observable HTTP/SQL outcomes unchanged.
- **Interface:** Support exposes existing lookups plus `hatSprachfreigabe`; Lifecycle public surface unchanged; view partials are private `require` files, not a new public API.
- **Locality:** Sprachfreigabe moves with `sprache` on Support; Absage steps stay on Lifecycle; view sections stay beside `dispo-view.php`. Procedural wrappers in `dispo.php` unchanged.
- **Tests that survive:** existing Support / Lifecycle / Guard / CastChange / DispositionList pins stay. New characterization: Support Sprachfreigabe true/false; Lifecycle Absage with guest-hold path; Disposition HTML snapshot from `listeAction` (or require of view with fixed extract vars) before partials.
- **Pin:** (1) existing Support/Lifecycle/Guard/CastChange characterization — run green before structure moves. (2) Support — person+role+lang in `qual` → true; missing → false. (3) Lifecycle — Absage of confirmed Probe with guest on Bestellung writes guest_hold and sets status X. (4) Disposition view — full HTML string for a fixed fixture day/id equals the pre-split capture. Kind: characterization + HTML snapshot. Equivalence script not chosen: small fixtures; HTML compared in-process.
- **Slices:** (1) pin tests. (2) gather `hatSprachfreigabe` + update Guard/CastChange. (3) deepen `raus`. (4) split `dispo-view` partials with HTML pin green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; one Sprachfreigabe lookup implementation; `raus` is an orchestrator of named steps; `dispo-view.php` only requires section partials (no duplicated section markup).
- **Decisions:** Default — German method name `hatSprachfreigabe` matching the codebase; boolean return so callers keep messages. View partials as sibling files `dispo-view-*.php` under `src/` (no new namespace). Same merge unit for 72–74. BC promise none → public seams unchanged except Support’s added method. No ADR-bar question. HTML must stay exactly the same when moving view markup.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/72-74-sprachfreigabe-lifecycle-view` delivers tickets 72, 73 and 74 together.

Tip: `c88385f0bd265a1a2f30e9dcf7d45ce03258c9e5` (use `git rev-parse refactor/72-74-sprachfreigabe-lifecycle-view`)

Pin: Sprachfreigabe reject via CastChange, Absage guest_hold via Lifecycle, dispo-view HTML fixture before structure.

Change: `DispositionSupport::hatSprachfreigabe`; Lifecycle `raus` named helpers; `dispo-view.php` orchestrates section partials. HTML byte-identical to fixture.

Checks (Docker): phpunit OK (72 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/72-74-sprachfreigabe-lifecycle-view`, then set tickets 72–74 `Status: done`.

### Merged

Branch `refactor/72-74-sprachfreigabe-lifecycle-view` merged into `main` (local ff-only).
