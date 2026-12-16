# Introduce Test Coverage: Metadata Required

Status: ready-for-agent
Blocked by: 20

Search words: Test Coverage: Metadata Required, PHPUnit

Every test states what it covers, so a class counts as covered only where a test means to test it. That keeps the coverage floor honest and shows classes that have no test of their own.

**Merge request will contain:** `requireCoverageMetadata="true"` and `failOnRisky="true"` (or `failOnAllIssues="true"`) in `phpunit.xml.dist`; `#[CoversClass]` / `#[UsesClass]` on every test class (PHPUnit 11 attributes); the rule added to `tests/README.md`; a green coverage-enabled PHPUnit run that does not drop below `.coverage-floor`.
