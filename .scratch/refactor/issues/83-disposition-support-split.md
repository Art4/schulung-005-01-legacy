# Split DispositionSupport into Kalender and entity lookups

Status: done

Blocked by:

Search words: DispositionSupport Kalender Lookups termin raum sprache personName TooManyPublicMethods

Where: `Theater\Disposition\DispositionSupport` — one class still holds Kalender/Zeit helpers (`z`, `datum`, `kalender`, `zeitraum`, `band`, `schnitt`) and Probe/Raum/Person/Sprache lookups (`raum`, `termin`, `sprache`, `personName`, `hatSprachfreigabe`) in `src/Theater/Disposition/DispositionSupport.php`.

Problem: Ticket 43 gathered both concerns out of procedural `dispo.php` into one support module on purpose. After the wrappers retired, that class is the shared calendar and lookup surface for Disposition, Rehearsal, Casting, Board, and HTTP. PHPMD TooManyPublicMethods is suppressed; the class docblock already names two jobs. A change to date validation and a change to Probe lookup still share one type.

Signal: Heat / leverage (call sites across ~15 Theater files) and Timing after ticket 79 — evidence: `DispositionSupport` suppressions and dual-job docblock; continues ticket 43. What the application does stays the same; only how the two jobs are named and grouped changes.

Continues: ticket 43 (Kalender + lookups gather into DispositionSupport).

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **Deepened modules:** (1) `Theater\Disposition\DispositionKalender` — one job: Kalender / Zeit helpers (`z`, `datum`, `kalender`, `zeitraum`, `band`, `schnitt`). (2) `Theater\Disposition\DispositionLookups` — one job: Probe/Raum/Person/Sprache lookups (`raum`, `termin`, `sprache`, `personName`, `hatSprachfreigabe`). `DispositionSupport` is deleted once callers point at the owning type.
- **Seam:** public methods keep today's signatures and return/throw behaviour; HTTP routes and HTML/SQL outcomes unchanged. Call sites construct `DispositionKalender` or `DispositionLookups` instead of `DispositionSupport`.
- **Interface:** Kalender exposes six calendar/time methods; Lookups exposes five lookup methods. Drop `@SuppressWarnings("PHPMD.TooManyPublicMethods")` with the split.
- **Locality:** both classes stay under `src/Theater/Disposition/`; date validation changes edit only Kalender; Probe/Raum/Person/Sprache lookup changes edit only Lookups.
- **Tests that survive:** full Integration suite as pin. `DispositionSupportTest` splits into `DispositionKalenderTest` and `DispositionLookupsTest` (`#[CoversClass]` each). Other tests that construct `DispositionSupport` retarget the method's owner. `DispositionLifecyclePinTest` and related pins keep assertions, updated constructors only.
- **Pin:** existing `DispositionSupportTest` / `DispositionLifecyclePinTest` characterization — run green on current `main` before structure moves. New characterization at each new type's public interface (same cases as today's Support tests for that half). Kind: characterization. Equivalence script not chosen: small return values / exceptions.
- **What changes and where:** add `DispositionKalender.php` and `DispositionLookups.php`; move method bodies; update every `DispositionSupport` call site under `src/Theater/` and `tests/`; delete `DispositionSupport.php`; search the tree for leftover name hits.
- **Slices:** (1) confirm existing Support / Lifecycle pin green on current tree (no structure commit). (2) `DispositionKalender` + its Integration pin (test-first for the new type). (3) `DispositionLookups` + its Integration pin (test-first). (4) retarget all call sites; delete `DispositionSupport`; retire `DispositionSupportTest` in favour of the two class pins. (5) Docker checks green; Theater coverage floor stays 100%; no predicate/coercion drift — annotate only for PHPStan.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor 100%; no `DispositionSupport` type left; browser URLs and observable behaviour unchanged.
- **Decisions:** Default — two sibling transitional modules named `DispositionKalender` / `DispositionLookups` (same pattern as `DispositionPausen` / `DispositionWahl`); no leftover facade (BC promise none). No ADR-bar question. Principle: locality of change (calendar vs lookups) and smaller interface per type.
- **This merge request:** delivers the whole of ticket 83.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge). UNMERGED — leave for Driver.

Branch `refactor/83-disposition-support-split` delivers ticket 83.

Refactor tip: `b6dd60368c64b22ecfabf61febb23a31382c5908` (structure; docs commits follow).
Branch HEAD after docs: use `git rev-parse refactor/83-disposition-support-split`.

Pin: existing `DispositionSupportTest` / `DispositionLifecyclePinTest` green on pre-split tree; then `DispositionKalenderTest` and `DispositionLookupsTest` characterization before callers moved.

Change: `DispositionKalender` holds Kalender/Zeit (`z`, `datum`, `kalender`, `zeitraum`, `band`, `schnitt`); `DispositionLookups` holds Probe/Raum/Person/Sprache (`raum`, `termin`, `sprache`, `personName`, `hatSprachfreigabe`); `DispositionSupport` deleted; all Theater and Integration call sites retargeted. TooManyPublicMethods suppression gone with the split.

Checks (Docker): phpunit OK (197 tests); phpstan analyse OK; php-cs-fixer check zero fixable; phpmd analyze src/Theater OK; Theater coverage floor 100% (1061/1061 lines). Browser URLs and observable behaviour unchanged.

One fact: no remaining `DispositionSupport` type in `src/` / `tests/` PHP (only historical docblock provenance) — proved by ripgrep and green suite.

Merge after Driver approval: `git checkout main && git merge --ff-only refactor/83-disposition-support-split`, then set ticket 83 `Status: done`. Housekeeping 29 stays open (due 2026-12-23).


### Merged

Branch `refactor/83-disposition-support-split` merged into `main` (local ff-only).
