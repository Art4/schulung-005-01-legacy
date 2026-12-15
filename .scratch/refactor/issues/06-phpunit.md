# Introduce PHPUnit

Status: done
Blocked by: 03

Search words: PHPUnit

A test suite that runs locally and catches regressions.

**Merge request will contain:** the PHPUnit dev dependency, a minimal `phpunit.xml.dist`, `tests/README.md` documenting the layout convention, only the test folders/testsuites relevant now, and a CI gate once a CI Runner exists. No rewriting of application tests beyond scaffolding.

## Comments

### Plan

- **What changes and where:** `composer.json` / `composer.lock` add `phpunit/phpunit` `^11.5` and `autoload-dev` PSR-4 `Theater\Tests\Unit\` → `tests/Unit/`. New `phpunit.xml.dist` with a `Unit` testsuite only. New `tests/README.md` documents the full seven-folder convention; only `tests/Unit/` is scaffolded. One example unit test for `Theater\Http\Request` (PSR-4). No CI job (ticket 01 CI Runner is `wontfix`).
- **Slices:** (1) dependency, lockfile, `phpunit.xml.dist`, `tests/README.md`; (2) `tests/Unit/Http/RequestTest.php`.
- **Done when:** `docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist` exits green; existing `php-cs-fixer check` still zero fixable files.
- **Decisions:** PHPUnit 11.x on PHP `^8.5` (matches app image). Namespace prefix `Theater\Tests\Unit\` derived from fulfilled PSR-4 root `Theater\`.
- **This merge request:** delivers the whole ticket.

### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->

Branch `refactor/06-phpunit` (commits `c0261c4`, `b8eaa57`) delivers the whole ticket. **Not merged** — awaiting Driver verdict.

**Checks (Docker):** `phpunit --configuration phpunit.xml.dist` — OK (1 test, 4 assertions); `php-cs-fixer check` — zero fixable files.

**Review:** Spec matches plan; scaffolding only, no application rewrites. CI gate skipped while CI Runner remains `wontfix`.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/06-phpunit`, then set `Status: done` and note the merge commit here.

### Merged

Branch `refactor/06-phpunit` merged into `main` (local ff-only).
