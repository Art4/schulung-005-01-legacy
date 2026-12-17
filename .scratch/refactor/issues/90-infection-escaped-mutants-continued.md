# Continue killing Infection escaped mutants

Status: done
Blocked by:

Search words: Infection, escaped mutants, mutation testing

Follow-up to ticket 89 (done at MSI 89.34 / 162 escaped after four parts). Strengthen characterization tests so more of the remaining escaped mutants fail, without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures. Prefer killing real weak assertions over chasing equivalent mutants; do not lower minima.

Highest remaining escape counts (from `var/infection/infection.log` after ticket 89): RehearsalClash (18), RehearsalTransition (17), RehearsalCall (14), DispositionPausen (12), RehearsalScheduler (11), RehearsalGuard (11), Response (10), CastChange (10), DispositionLifecycle (9), DayBoard (9), DispositionKalender (8), DispositionHelpers (7), BrettBoard (6). Reproduce with the Docker command in `tests/README.md`.

**Where / Problem / Signal:** Coverage is complete, but many planted faults still pass the suite — especially CastChange / DayBoard / Lifecycle (less characterized in ticket 89) and leftovers in prior hotspots that may still be weak assertions rather than true equivalents. Observable behaviour stays the same.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

- **What changes and where:** strengthen Integration characterization tests (and add cases) for remaining Infection escape hotspots so planted faults fail those tests; raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only to scores a fresh full local Infection run measures after each delivered part. No production business-rule or URL changes. Pin: existing Integration suites for the touched classes (already green on current behaviour).
- **Deepened module / seam / interface / locality:** not a structural reshape — public seams stay (`CastChange::apply`, `DayBoard::apply`, `DispositionLifecycle::raus`/`freigabe`, list loaders, prior Rehearsal/Disposition modules). Locality is tests under `tests/Integration/` plus the Infection ratchet config. Prefer killing real weak assertions; leave true equivalents for later parts or Housekeeping, never by lowering minima.
- **Slices (parts — reviewable clusters; one merge unit per part):**
  1. **CastChange + DayBoard + DispositionLifecycle** (~28 escapes): return/cover/frozen/guard/journal/kind/zeitraum/festschreiben characterization.
  2. **BesetzungList + DispositionList + DispositionPersonConstraints** (~9) and other small list escapes still killable by count/binding assertions.
  3. **Prior-hotspot leftovers** (Clash/Transition/Call/Guard/Pausen/Scheduler/Helpers/Kalender) where a weak assertion remains — skip true equivalents.
  4. **Response / Db / BrettBoard leftovers** + final ratchet if still above minima (CLI-invisible `header()` mutants may stay).
- **Done when (whole ticket):** escaped count materially reduced vs the ticket-89 baseline (162 at MSI 89.34); `docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist` exits 0; minima in `infection.json5.dist` equal the latest measured MSI/covered MSI and are ≥ 89.34.
- **Decisions:** cut by file clusters so each merge unit stays one kind of change (stronger characterization) and agent-reviewable. Default: no Infection ignore-list for equivalents in this ticket. Size: ~162 escapes → four parts as above.
- **This merge request:** part 1 only (CastChange + DayBoard + DispositionLifecycle + ratchet raise from that run). Parts 2–4 stay on the ticket.

### Branch `refactor/90-infection-escaped-cast-dayboard`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `fd7c407`.

Delivers ticket 90 **part 1** (CastChange + DayBoard + DispositionLifecycle): stronger Integration characterization (stammbesetzung return 0, multi-future journal, past cover vs freeze, cues/insp guard on confirmed abdeckung, cancelled probe skips open-Gast guard, Zusatz zeitraum/kind labels, mitglied cues guard, Aushang freeze+journal, raus cover/frozen_role and exact guest_hold band); `infection.json5.dist` minMsi/minCoveredMsi raised **89.34 → 90.92** from full local run (escaped **162 → 138**). Parts 2–4 remain on the ticket. Also records ticket 89 Status done after Driver merge at `d384dc4`.

**Checks (Docker):**
- phpunit — OK (319 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 90.92 (measured MSI 90.92 / escaped 138 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/90-infection-escaped-cast-dayboard`; after merge, leave ticket 90 open (parts remain) and note the part merged here.

### Part 1 merged

<!-- continuous-refactoring:comment -->
Part 1 (CastChange + DayBoard + DispositionLifecycle) merged on `main` at `2b63bd3` (prepared tip `fd7c407` was an ancestor). Ticket stays open for parts 2–4.

### Branch `refactor/90-infection-escaped-list-constraints`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `ade6ae3`.

Delivers ticket 90 **part 2** (BesetzungList + DispositionList + DispositionPersonConstraints): stronger Integration characterization (multi-abdeckung and multi-dayProbe counts, production-scoped roles, day-scoped holds, multi-slot returns, partial auxiliary overlap, except-rehearsal GastAbsage still seeing other holds, morning window free for probe-title overlap); `infection.json5.dist` minMsi/minCoveredMsi raised **90.92 → 91.44** from full local run (escaped **138 → 130**). CastString on `DispositionPersonConstraints::overlappingProbeTitle` left as SQLite string-equivalent. Parts 3–4 remain on the ticket.

**Checks (Docker):**
- phpunit — OK (322 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 91.44 (measured MSI 91.44 / escaped 130 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/90-infection-escaped-list-constraints`; after merge, leave ticket 90 open (parts remain) and note the part merged here.

### Part 2 merged

<!-- continuous-refactoring:comment -->
Part 2 (BesetzungList + DispositionList + DispositionPersonConstraints) merged on `main` at `6635e5e` (prepared tip `ade6ae3` was an ancestor). Ticket stays open for parts 3–4.

### Branch `refactor/90-infection-escaped-prior-hotspots`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `6c0c057`.

Delivers ticket 90 **part 3** (prior-hotspot leftovers Clash/Transition/Call/Guard/Pausen/Helpers): stronger Integration characterization (Technik nachlauf from earlier probe, continue-after-mismatch pairing, role einsatz + empty fenster nulls, person/role dual-slot allowance, sorted pause role blocks, slash-separated mask keys); `infection.json5.dist` minMsi/minCoveredMsi raised **91.44 → 92.23** from full local run (escaped **130 → 118**). Scheduler/Kalender leftovers and other equivalents skipped. Part 4 remains on the ticket.

**Checks (Docker):**
- phpunit — OK (331 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 92.23 (measured MSI 92.23 / escaped 118 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/90-infection-escaped-prior-hotspots`; after merge, leave ticket 90 open (part 4 remains) and note the part merged here.

### Part 3 merged

<!-- continuous-refactoring:comment -->
Part 3 (prior-hotspot leftovers Clash/Transition/Call/Guard/Pausen/Helpers) merged on `main` at `8fd9111` (prepared tip `6c0c057` was an ancestor). Ticket stays open for part 4.

### Branch `refactor/90-infection-escaped-response-db-brett`

<!-- continuous-refactoring:comment -->
Prepared for Driver review (local, unmerged; no forge). Tip `4d51f313d97756b0b3470f97cd719cab1600b8cb`.

Delivers ticket 90 **part 4** (Response / Db / BrettBoard leftovers + ratchet): stronger Unit characterization for `Db::theaterDb` (pre-seeded marker table pins DSN path; `PRAGMA foreign_keys` / `busy_timeout=5000`); Response `header()` mutants left as CLI-invisible; BrettBoard `busyTimeout`/`finalize`/`close` left as equivalents (no observable getter / short-lived handles); ERRMODE `setAttribute` left as PDO-default equivalent. `infection.json5.dist` minMsi/minCoveredMsi raised **92.23 → 92.43** from full local run (escaped **118 → 115**). Whole-ticket Done when is met (material reduction from 162 @ 89.34; Infection exit 0; minima = measured). After Driver merge, set Status done; ~115 leftovers remain as equivalents / CLI-invisible, not by lowering minima.

**Checks (Docker):**
- phpunit — OK (331 tests)
- phpstan analyse -c phpstan.neon — OK
- php-cs-fixer check — zero fixable files
- phpmd analyze src/Theater --ruleset phpmd.xml.dist — OK
- coverage with XDEBUG_MODE=coverage — Lines 100% (1059/1059), .coverage-floor = 100
- infection (XDEBUG_MODE=coverage) — exit 0 at min 92.43 (measured MSI 92.43 / escaped 115 on two consecutive runs)

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/90-infection-escaped-response-db-brett`; after merge, set ticket 90 `Status: done` (all four parts delivered; whole Done when met) and note the part merged here.

### Part 4 merged — ticket done

<!-- continuous-refactoring:comment -->
Part 4 (Response / Db / BrettBoard leftovers + ratchet) is on `main` at `9570830` (prepared tip `4d51f31` was an ancestor). Whole-ticket Done when met: escaped **162 → 115**, MSI **89.34 → 92.43**, Infection exits 0, minima equal measured and ≥ 89.34. Status set to done. Remaining ~115 escapes (prior-hotspot equivalents, CLI-invisible Response `header()`, BrettBoard/Db leftovers) continue under a follow-up ticket.
