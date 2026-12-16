# Introduce Test Coverage: Strict Metadata

Status: done
Blocked by: 25

Search words: Test Coverage: Strict Metadata, PHPUnit

Every unit test also names what it runs without covering (`#[UsesClass]` / `#[UsesMethod]`), and integration/functional tests carry size attributes so accidental coverage does not inflate the floor.

**Merge request will contain:** `beStrictAboutCoverageMetadata="true"` in `phpunit.xml.dist`; Uses metadata on unit tests; `#[Medium]` / `#[Large]` on integration/functional tests when those suites exist; the rule added to `tests/README.md`; a green coverage-enabled run.

## Comments

### Plan

Batched with tickets 25 and 27 on branch `refactor/25-27-coverage-metadata`. See ticket 25 Plan for slices and Done when. No Integration/Functional suites yet — size attributes deferred until those folders hold tests. `RequestTest` needs no `#[UsesClass]` (only covers `Request`).

### Branch `refactor/25-27-coverage-metadata`

<!-- continuous-refactoring:comment -->
Prepared for Driver review with ticket 25. See ticket 25 for checks and merge instructions.

### Merged

Branch `refactor/25-27-coverage-metadata` merged into `main` (local ff-only).
