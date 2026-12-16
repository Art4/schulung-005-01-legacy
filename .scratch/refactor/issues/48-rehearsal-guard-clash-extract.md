# Extract room and transition Prüflogik from RehearsalGuard into a dedicated module

Status: done
Blocked by:

Where: `src/RehearsalGuard.php` — class from line 9; room clash / Requisite / Personenübergänge still live as private methods on the same type as Bestätigung and Personen checks (`collectRaumUndUebergaenge` from line 146 through `oeffentlicherDurchgangMinuten` at line 352). Ticket 45 deepened the private bodies and left class Excess for a later extract.

Problem: After tickets 34, 39 and 45, `RehearsalGuard` still bags every Prüflogik concern in one class. PHPMD at default codesize limits reports ExcessiveClassComplexity 84 (threshold 50) and cyclomatic complexity 12 on `raumPuffer`. Room padding / Vormerkung override / Originalrequisite / building and admission gaps change on a different axis than Klaus Kinski / Sprachfreigabe / Doppel-Einsätze. A rule change in one cluster forces reading the whole type.

Signal: Tooling pressure (PHPMD ExcessiveClassComplexity at default limits) and Missing locality (room/transition vs person/confirmation in one shallow surface) — evidence: `src/RehearsalGuard.php:9`, `:222`; deferred extract note on ticket 45. Continues tickets 30, 34, 39 and 45.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 49 and 50 in one merge unit (same Disposition leftover surface; larger merge unit).

- **Deepened modules:** (1) `RehearsalClash` in `src/RehearsalClash.php` — one job: room clash / Originalrequisite / Personenübergänge formerly private on `RehearsalGuard` (`collectRaumUndUebergaenge` through `oeffentlicherDurchgangMinuten`); Guard keeps `assertAllowed`, Bestätigung and Personen checks and delegates the collect. (2) `DispositionFreeze` in `src/DispositionFreeze.php` — one job: Ensemble freeze (`gefroren` / `festschreiben`) formerly copied on Scheduler and Call; DayBoard aushang routes through it. (3) `RehearsalCall` — same public job (`apply`), implementation of `einsatz` split into named private methods (validate Auswahl + Fenster vs insert slot row).
- **Seam:** `pruef` / `RehearsalGuard::assertAllowed`; `RehearsalCall::apply` / `festschreiben` for freeze callers; Scheduler nachbuchung and DayBoard aushang. Observable HTTP and SQL outcomes unchanged.
- **Interface:** Guard public methods unchanged; Clash exposes the collect used by Guard (package-private via Guard composition); `DispositionFreeze` exposes `gefroren` / `festschreiben`; Call `einsatz` stays private, public `festschreiben` becomes a thin delegate or callers use Freeze directly.
- **Locality:** Clash beside Guard; Freeze beside Lifecycle / Wahl; Call stays in `src/RehearsalCall.php`; `dispo.php` / `index.php` require new files as needed.
- **Tests that survive:** `RehearsalGuardTest`, `RehearsalCallTest`, Scheduler / DayBoard pins. New class pin for `DispositionFreeze` and `RehearsalClash` (or Guard pin covering clash via `pruef`).
- **Pin:** existing Guard / Call / Scheduler / DayBoard characterization — run green before structure moves. Add: (1) `DispositionFreeze::festschreiben` no-op when already frozen and writes `called`+`frozen` for a troupe slot; (2) room-clash path still throws via `pruef` after extract (Guard pin). Kind: characterization. Equivalence script not chosen: exceptions / small DB side effects.
- **What changes and where:** move Guard room/transition privates to `RehearsalClash`; add `DispositionFreeze` and replace three call sites; split `einsatz` validation vs insert; update requires and tests.
- **Slices:** (1) pin Freeze (+ keep existing pins green); (2) extract `RehearsalClash` + Guard delegate; (3) gather `DispositionFreeze` + replace copies; (4) deepen Call `einsatz`; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; PHPMD codesize at default limits no longer flags Guard ExcessiveClassComplexity or Call `einsatz` Cyclomatic/NPath; one `festschreiben` implementation.
- **Decisions:** Default — `RehearsalClash` as transitional non-`Theater\` class beside Guard (same pattern as tickets 42–47), not a full Theater\ move yet. Default — `DispositionFreeze` beside Lifecycle; DayBoard calls Freeze directly; Call/Scheduler thin delegates or inline Freeze. Default — private methods on Call for `einsatz` (same pattern as tickets 37–41). Same merge unit for 48–50. BC promise none → `pruef` and Call public surface stay as thin edges where needed.
- **This merge request:** delivers the whole of tickets 48, 49 and 50.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/48-50-disposition-deepen-gather` delivers tickets 48, 49 and 50 together.

Tip: `8dde489eb1c4c65be454d91ed87d31979feec1ca` (branch tip; use git rev-parse)

Pin: `DispositionFreezeTest` and Guard room-clash characterization committed before callers moved. Existing Guard / Call / Scheduler / DayBoard pins stayed green.

Change: `RehearsalClash` holds room/transition Prüflogik; `DispositionFreeze` holds Ensemble freeze; `RehearsalCall::einsatz` validates through named helpers then inserts; Guard / Scheduler / DayBoard use the shared modules.

Checks (Docker): phpunit OK (36 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100%. PHPMD codesize at default limits no longer flags Guard ExcessiveClassComplexity or Call `einsatz` Cyclomatic/NPath (`raumPuffer` on Clash remains CC 12).

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/48-50-disposition-deepen-gather`, then set tickets 48–50 `Status: done` and note the merge on each. Housekeeping 29 stays open (due 2026-12-23).



### Merged

Branch `refactor/48-50-disposition-deepen-gather` merged into `main` (local ff-only).
