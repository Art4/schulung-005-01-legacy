# Gather freeze-when-published behind DispositionFreeze

Status: done
Blocked by:

Where: identical “confirmed Probe + day already has Aushang → festschreiben” checks in `src/RehearsalScheduler.php` (`beiAushangEinfrieren`, from line 207) and `src/RehearsalCall.php` (`apply`, from line 27). Ticket 49 gathered `gefroren` / `festschreiben` into `DispositionFreeze`; the policy that decides *when* to freeze after a write still lives in both callers.

Problem: Changing when Ensemble-Aufrufe freeze after a Bestellung or Termin change means editing two write modules the same way. The freeze module already owns how to festschreiben; the publication-day guard belongs with it. Continues ticket 49.

Signal: Missing locality (policy that changes with freeze lives apart from `DispositionFreeze`). Heat: `RehearsalCall` 6 / `RehearsalScheduler` 5 of the last 300 commits. Low risk: one new method on Freeze; callers become one-liners. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 70 and 71 in one merge unit (Termin/Bestellung write path + leftover Einzelabdeckung deepen; prefer larger merge units). This merge request delivers the whole of tickets 69, 70 and 71.

- **Deepened / gathered modules:** (1) `DispositionFreeze` — one job remains Ensemble freeze; gains `beiAushangFestschreiben(PDO, array $r)` for the duplicated “status B + publication on day → festschreiben” policy from `RehearsalScheduler::beiAushangEinfrieren` and `RehearsalCall::apply`. Scheduler drops the private helper; Call calls Freeze. (2) `RehearsalScheduler` — same public `apply`; `terminJournal` splits into named private helpers (Wiederansetzen / Neu / Terminänderung / Bestätigung-or-Daten). (3) `CastChange` — same public `apply`; `einzelabdeckung` splits into Probe/Rolle assert, cover clear vs set (with Sprachfreigabe), then `pruef` / Freigabe.
- **Seam:** `DispositionFreeze` public methods; `RehearsalScheduler::apply`; `RehearsalCall::apply`; `CastChange::apply`. Observable HTTP/SQL outcomes unchanged.
- **Interface:** Freeze exposes `gefroren`, `festschreiben`, and `beiAushangFestschreiben`; Scheduler/Call/CastChange public surfaces unchanged.
- **Locality:** freeze-when-published policy moves with Freeze; journal branches stay on Scheduler; cover write steps stay on CastChange. Procedural wrappers in `dispo.php` unchanged.
- **Tests that survive:** existing `DispositionFreezeTest`, `RehearsalSchedulerTest`, `RehearsalCallTest`, `CastChangeTest` stay. New characterization at Freeze for when-published; journal note pins on Scheduler; clear-cover pin on CastChange.
- **Pin:** (1) existing characterization above — run green before structure moves. (2) Freeze — confirmed Probe with publication day → festschreibt; Vormerkung or no publication → no freeze. (3) Scheduler buchen → journal “Probe angesetzt und bestätigt”; speichern day/room change → “Termin geändert…” prefix. (4) CastChange abdeckung with empty person clears cover. Kind: characterization. Equivalence script not chosen: exceptions / small DB side effects.
- **Slices:** (1) pin tests. (2) gather `beiAushangFestschreiben` + update Scheduler/Call. (3) deepen `terminJournal`. (4) deepen `einzelabdeckung`.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; one freeze-when-published implementation; `terminJournal` and `einzelabdeckung` are orchestrators of named steps.
- **Decisions:** Default — German method names matching the codebase (`beiAushangFestschreiben`, journal helpers named after note kinds). Same merge unit for 69–71. BC promise none → public seams unchanged except Freeze’s added method. No ADR-bar question.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/69-71-freeze-journal-abdeckung` delivers tickets 69, 70 and 71 together.

Tip: `8e2c3b3b7fc93f82b84ab67a1692e1ca605de021` (use `git rev-parse refactor/69-71-freeze-journal-abdeckung`)

Pin: freeze-when-published via Call + journal notes + clear Einzelabdeckung before structure; Freeze `beiAushangFestschreiben` tests with the gather.

Change: `DispositionFreeze::beiAushangFestschreiben`; Scheduler `terminJournal` named helpers; CastChange `einzelabdeckung` named helpers. Public `apply` seams unchanged.

Checks (Docker): phpunit OK (68 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/69-71-freeze-journal-abdeckung`, then set tickets 69–71 `Status: done`.

### Merged

Branch `refactor/69-71-freeze-journal-abdeckung` merged into `main` (local ff-only).
