# Test Coverage: Complete — cover the remaining classes

Status: ready-for-agent
Blocked by: 25

Search words: Test Coverage: Complete, PHPUnit

Bring every measured class under a test of its own so no production code changes without a test that notices. Floor stays at 100 % (`.coverage-floor` already reads `100`); after metadata-required, re-measure and cover any class that falls short.

**Merge request will contain:** characterization tests for any class under 100 % line coverage on the Clover report after metadata-required; `.coverage-floor` held at or raised to 100; no `@codeCoverageIgnore` unless a human reviews an exclude in `phpunit.xml.dist`.
