# Introduce Test Coverage: Strict Metadata

Status: ready-for-agent
Blocked by: 25

Search words: Test Coverage: Strict Metadata, PHPUnit

Every unit test also names what it runs without covering (`#[UsesClass]` / `#[UsesMethod]`), and integration/functional tests carry size attributes so accidental coverage does not inflate the floor.

**Merge request will contain:** `beStrictAboutCoverageMetadata="true"` in `phpunit.xml.dist`; Uses metadata on unit tests; `#[Medium]` / `#[Large]` on integration/functional tests when those suites exist; the rule added to `tests/README.md`; a green coverage-enabled run.
