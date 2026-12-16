# Deepen CastChange by splitting Stammbesetzung bodies

Status: done
Blocked by:

Where: `src/CastChange.php` — private `stammbesetzung()` from line 58. Ticket 40 split `apply` into Einzelabdeckung / Stammbesetzung; the Stammbesetzung body still packs übernehmen vs aufheben, the Bond/Vampir simultaneous-cast check, cover/`frozen_role` for past Proben, and Sprachfreigabe plus Prüflogik for future Proben in one method.

Problem: The named Besetzung ops exist, but Stammbesetzung remains shallow relative to the rules it hides. A change to Zweitbesetzung übernehmen vs past-cover freeze vs future Sprachfreigabe each forces reading the whole method. Continues ticket 40 on the same module.

Signal: Understandability and Domain criticality (Stammbesetzung / Sprachfreigabe / Bond–Vampir in Geschäftsregeln) — evidence: `src/CastChange.php:58` (~57 lines). Hot spot behind `src/casting.php` (11 of the last 300 commits). Low risk: private helpers on an existing transitional module, same pattern as tickets 50 and 56.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 58 and 59 in one merge unit (same Besetzung / Bestellung leftover surface; larger merge unit).

- **Deepened / gathered modules:** (1) `CastChange` — same public job (`apply` / `stammbesetzung`), implementation split so übernehmen/aufheben, Bond/Vampir check, past cover/`frozen_role`, and future Sprachfreigabe+Prüflogik are named private helpers. (2) `BesetzungList` (new) — one job: load the Besetzung index view model that today lives in `BesetzungController::indexAction` and in query blocks inside `casting-view.php`. (3) `RehearsalCall` — same public job (`apply` / `slotAendern`), split so Aufnahme, Gruppen-Ausnahme and Nachbestellen are named private helpers.
- **Seam:** `CastChange::apply(...)` unchanged; `BesetzungList::load(PDO, string $day, int $id): array` new; `BesetzungController::indexAction` becomes extract/delegate like `listeAction`; `RehearsalCall::apply(...)` unchanged.
- **Interface:** public methods above; private helpers stay private. View consumes preloaded `$abdeckungen` / `$dayProbes` (names may match the load keys) instead of running SQL.
- **Locality:** keep transitional non-`Theater\` classes beside existing modules; leave `MiniOrm` / `Rolle` where they are; leave procedural wrappers alone.
- **Tests that survive:** `CastChangeTest`, `RehearsalCallTest`; add `BesetzungListTest` at the new load seam; extend Call pins for slot ops where missing.
- **Pin:** existing `CastChangeTest` (abdeckung; Bond/Vampir; controller delegate) and `RehearsalCallTest` (einsatz; cancelled; controller delegate) — green before structure moves. New characterization on `BesetzungList::load` (empty day; probe + roles + day probe list). Kind: characterization. Equivalence script not chosen: side effects are DB rows / view-model arrays, fixtures small.
- **What changes and where:** private methods on `CastChange` for Stammbesetzung bodies; add `src/BesetzungList.php` + slim `indexAction` + slim `casting-view.php`; private methods on `RehearsalCall` for `slotAendern` ops; require new file from `index.php`; add/extend tests.
- **Slices:** (1) confirm existing pins green + add BesetzungList pin (+ Call slot pins if needed); (2) deepen CastChange `stammbesetzung`; (3) extract `BesetzungList` + controller/view wire; (4) deepen Call `slotAendern`; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; `stammbesetzung` / `slotAendern` are orchestrators of named helpers; `indexAction` no longer holds the role-table query block; `casting-view.php` no longer opens its own cover/qual/day-probe SQL.
- **Decisions:** Default — transitional non-`Theater\` classes (same pattern as tickets 42–56), not a full Theater\ move yet. Default — private helpers on CastChange/Call; new `BesetzungList` beside `DispositionList`. Same merge unit for 57–59. BC promise none → HTML and SQL outcomes stay identical. Principle weighed: reader load — named helpers and one read module over dense method/view bags; technique: extract module + deepen private bodies.
- **This merge request:** delivers the whole of tickets 57, 58 and 59.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/57-59-besetzung-call-deepen` delivers tickets 57, 58 and 59 together.

Tip: `40c1342fa135784a212c9f761076e34bb26a2e0e` (structure tip; use git rev-parse)

Pin: CastChangeTest (abdeckung; Bond/Vampir; aufheben; controller) and RehearsalCallTest (einsatz; cancelled; aufnahme; gruppen_ausnahme; nachbestellen; controller) committed before structure moved; BesetzungListTest committed with the extract.

Change: CastChange Stammbesetzung helpers; BesetzungList + slim indexAction/casting-view; RehearsalCall slotAendern helpers.

Checks (Docker): phpunit OK (50 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. PHPMD codesize at default limits clean on CastChange / RehearsalCall / BesetzungList / casting.php.

**Review:** Spec matches plan. Standards: reader load down on stammbesetzung / indexAction+view SQL / slotAendern; `extract()` in indexAction kept as the thinnest wire to casting-view locals (same as listeAction).

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/57-59-besetzung-call-deepen`, then set tickets 57–59 `Status: done`. Housekeeping 29 stays open (due 2026-12-23).

### Merged

Branch `refactor/57-59-besetzung-call-deepen` merged into `main` (local ff-only).
