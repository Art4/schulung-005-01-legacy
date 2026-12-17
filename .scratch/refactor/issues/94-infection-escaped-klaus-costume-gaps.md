# Kill Infection escapes in Klaus 30-minute and costume-on-later-slot gaps

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalTransition, Klaus, costume, uebergangsMinuten

Follow-up to ticket 93 (done at MSI 93.22 / 103 escaped on `main` @ `4e98ff1`). Strengthen characterization tests for remaining escapes that are real assertion gaps — Klaus scenic-to-next buffer `max($n, 30)` vs 29, and building-gap costume taken only from the later pairing slot (`$b[3]`) so swapping costume for role index still passes — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler (except the two targeted above), Pausen boundary Continue_/comparisons / LogicalAnd (hard boundaries under current fixtures), Guard loop LessThan (self-compare at `j==i` is inert), Transition LessThanOrEqualTo at equal starts (both orders throw for positive-length overlapping windows), Transition pairing start-index swaps after ticket 93, PersonConstraints CastString (titles stay strings from SQLite), Scheduler `array_fill` start index (implode still yields the same `?` count).

**Where / Problem / Signal:** Coverage is complete, but (1) Klaus reject uses a 20-minute gap and allow uses exactly 30, so `30 → 29` still passes both; (2) costume building-gap reject puts costume on the earlier slot only, so `$b[3] → $b[4]` (role) still sees `$a[3]` and keeps the 25-minute path. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `RehearsalTransitionTest` — (1) Klaus after scenic probe with a 29-minute gap must throw (kills `uebergangsMinuten` DecrementInteger `30 → 29`); (2) cross-building gap of 24 minutes with costume only on the later pairing slot must throw (kills IncrementInteger `$b[3] → $b[4]` while `$a[3]` stays false); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for RehearsalTransition (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/RehearsalTransitionTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Klaus 29-minute reject + costume-on-later-slot 24-minute reject** (~2 targeted escapes) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-93 baseline (103 at MSI 93.22) for the targeted mutants; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 93.22.
- **Decisions:** one merge unit (two related assertion gaps in the same Transition minutes helper). Default: no Infection ignore-list. Also records ticket 93 Status done after merge on `main` @ `4e98ff1`.
- **This merge request:** the whole ticket (single part).

### Branch `refactor/94-infection-escaped-klaus-costume-gaps`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `0b06cbf4090196a19064c7c1142be212b0061c45`.

Delivers ticket 94 (Klaus 29-minute reject + costume-on-later-slot 24-minute reject): stronger Integration characterization so `uebergangsMinuten` DecrementInteger `30 → 29` and building-gap costume `$b[3] → $b[4]` fail; `infection.json5.dist` minMsi/minCoveredMsi raised **93.22 → 93.35** from full local run (escaped **103 → 101**). Also records ticket 93 Status done after merge on `main` @ `4e98ff1`.

**Checks (Docker):**
- phpunit — OK (341 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100%, .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 93.35 (measured MSI 93.35 / escaped 101)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/94-infection-escaped-klaus-costume-gaps`; after merge, set ticket 94 `Status: done` (single-part ticket; Done when met) and note the merge here.

### Merged on main @ 5058d71

<!-- continuous-refactoring:comment -->
Merged into `main` at `5058d71`. Done when met: escaped **103 → 101**, MSI **93.22 → 93.35**, `infection.json5.dist` minima equal measured 93.35, Infection exits 0. Status set to done.
