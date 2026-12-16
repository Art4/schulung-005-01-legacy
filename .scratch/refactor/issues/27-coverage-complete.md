# Test Coverage: Complete — cover the remaining classes

Status: done
Blocked by: 25

Search words: Test Coverage: Complete, PHPUnit

Bring every measured class under a test of its own so no production code changes without a test that notices. Floor stays at 100 % (`.coverage-floor` already reads `100`); after metadata-required, re-measure and cover any class that falls short.

**Merge request will contain:** characterization tests for any class under 100 % line coverage on the Clover report after metadata-required; `.coverage-floor` held at or raised to 100; no `@codeCoverageIgnore` unless a human reviews an exclude in `phpunit.xml.dist`.

## Comments

### Plan

Batched with tickets 25 and 26 on branch `refactor/25-27-coverage-metadata`. Scope today is only `Theater\Http\Request`, already covered by `RequestTest` with `#[CoversClass]`. After metadata flags, re-measure; if still 100 %, keep `.coverage-floor` at 100 and close with evidence — no further characterization tests required unless coverage drops.

### Branch `refactor/25-27-coverage-metadata`

<!-- continuous-refactoring:comment -->
Prepared for Driver review with ticket 25. Coverage stayed at 100% after metadata; no extra characterization tests. See ticket 25 for checks and merge instructions.

### Merged

Branch `refactor/25-27-coverage-metadata` merged into `main` (local ff-only).
