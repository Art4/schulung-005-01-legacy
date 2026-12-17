# Kill Infection escape in Transition pairing ReturnRemoval

Status: ready-for-agent
Blocked by:

Search words: Infection, escaped mutants, mutation testing, RehearsalTransition, uebergangPaarung

Follow-up to ticket 92 (done at MSI 93.09 / 105 escaped on `main` @ `34a942b`). Strengthen characterization tests for a remaining escape that is a real assertion gap — `uebergangPaarung` ReturnRemoval when the current rehearsal starts earlier and a 12-minute building gap must still allow — without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Skip in this ticket (known or treated as unkillable without behaviour change): Response CLI-invisible `header()` (~10), BrettBoard busyTimeout/finalize/close (~6), Db ERRMODE setAttribute, SessionBootstrap mkdir `&&`/`||` race shape, CastInt/SQLite affinity leftovers (DayBoard/CastChange/Call/Scheduler/Helpers), DispositionFreeze ArrayItemRemoval (PDO SQLite param reuse), DayBoard fenster index swaps (equivalent under `schnitt` for interior points), Helpers ConcatOperandRemoval / LessThan / Continue_ (schema allows only one person per role slot; single-entry falsy lists make break≡continue), Kalender Concat/preg leftovers already worked in ticket 89, prior-hotspot Increment/Decrement integer buffer leftovers in Clash/Transition/Call/Guard/Pausen/Scheduler, Pausen boundary Continue_/comparisons / LogicalAnd (hard boundaries under current fixtures), Guard loop LessThan (self-compare at `j==i` is inert), Transition LessThanOrEqualTo at equal starts (both orders throw for positive-length overlapping windows), PersonConstraints CastString (titles stay strings from SQLite).

**Where / Problem / Signal:** Coverage is complete, but removing the early return in `uebergangPaarung` still passes because allow-cases always used a later current rehearsal (so the `<=` branch was never taken on green paths). Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization in `RehearsalTransitionTest` — when the current rehearsal starts earlier than the other and rooms are in different buildings, a gap of exactly twelve minutes without costume must allow (kills `uebergangPaarung` ReturnRemoval, which would swap order and throw); raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. No production business-rule or URL changes. Pin: existing Integration suite for RehearsalTransition (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay. Locality is `tests/Integration/Disposition/RehearsalTransitionTest.php` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later tickets or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **Transition earlier-current building-gap allow** (~1 targeted escape) + ratchet raise from that run.
- **Done when (whole ticket):** escaped count reduced vs the ticket-92 baseline (105 at MSI 93.09) for the targeted mutant; `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 93.09.
- **Decisions:** one merge unit (single assertion-gap). Default: no Infection ignore-list. Also records ticket 92 Status done after merge on `main` @ `34a942b`.
- **This merge request:** the whole ticket (single part).
