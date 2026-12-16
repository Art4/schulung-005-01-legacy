# Introduce Test Coverage: Metadata Required

Status: claimed
Blocked by: 20

Search words: Test Coverage: Metadata Required, PHPUnit

Every test states what it covers, so a class counts as covered only where a test means to test it. That keeps the coverage floor honest and shows classes that have no test of their own.

**Merge request will contain:** `requireCoverageMetadata="true"` and `failOnRisky="true"` (or `failOnAllIssues="true"`) in `phpunit.xml.dist`; `#[CoversClass]` / `#[UsesClass]` on every test class (PHPUnit 11 attributes); the rule added to `tests/README.md`; a green coverage-enabled PHPUnit run that does not drop below `.coverage-floor`.

## Comments

### Plan

Batched with tickets 26 and 27 on branch `refactor/25-27-coverage-metadata` (AGENTS.md larger merge units; one production class and one unit test).

- **What changes and where:** `phpunit.xml.dist` sets `requireCoverageMetadata="true"`, `failOnRisky="true"`, and (ticket 26) `beStrictAboutCoverageMetadata="true"`. `tests/Unit/Http/RequestTest.php` gains `#[CoversClass(Request::class)]` (no Uses needed — the test only touches `Theater\Http\Request`). `tests/README.md` gains the metadata-required and strict-metadata rules. Coverage re-measured; `.coverage-floor` stays `100` when still met (ticket 27 — only `Request` is in scope).
- **Slices:** (1) phpunit metadata flags + CoversClass + README rules; (2) coverage re-measure / floor confirm.
- **Done when (Docker):** plain `phpunit` green; coverage run with `XDEBUG_MODE=coverage` green and line coverage ≥ `.coverage-floor`; no risky tests.
- **Decisions:** default — batch 25–27 in one reviewable merge unit; PHPUnit 11 attributes (not annotations).
- **This merge request:** delivers tickets 25, 26, and 27 together.
