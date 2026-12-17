# Strengthen tests against Infection escaped mutants

Status: ready-for-agent
Blocked by: 88

Search words: Infection, escaped mutants, mutation testing

After Infection adoption (ticket 88), the first full local run left **411 escaped** mutants at MSI 72.94% (100% mutation code coverage). Strengthen assertions so tests catch those faults without changing business rules or URLs; then raise `minMsi` / `minCoveredMsi` in `infection.json5.dist` only as far as a fresh full run supports.

Highest escape counts by file (from the adoption run’s text log): RehearsalScheduler (54), DispositionPausen (43), DispositionHelpers (40), RehearsalClash (40), RehearsalTransition (40), DispositionKalender (32), RehearsalCall (31), RehearsalGuard (30). Reproduce with the Docker command in `tests/README.md`; readable detail in `var/infection/infection.log` / `infection.json` after a local run.

**Where / Problem / Signal:** Tests reach the code (coverage complete) but do not notice many planted faults — the gap Infection measures. Prefer characterization tests that pin observable outcomes; do not weaken Infection minima to make the run green.

## Comments
