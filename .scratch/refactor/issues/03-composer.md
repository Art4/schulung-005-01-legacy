# Introduce Composer

Status: open
Blocked by:

Search words: Composer

Declare and install PHP dependencies with Composer so later tooling (PHPUnit, PHPStan, PHP CS Fixer, Rector) can be added as packages.

**Merge request will contain:** `composer.json` (and lockfile per project type), `vendor/` in `.gitignore`, and a Housekeeping template line for `composer update` when that template exists. No other tool adoption in the same change.

## Comments

### Plan

What changes and where
- Add `composer.json` at the repository root with `type: project`, PHP `^8.5` requirement, and a short description derived from the project's domain docs.
- Run `composer install` in Docker (official `composer` image) to generate `composer.lock`; commit the lockfile.
- Ensure `vendor/` is ignored (add `/vendor/` to `.gitignore`; existing vendor path rules stay).
- No Housekeeping template exists in this repo; skip the Housekeeping line until that mechanism exists.

Slices
1. Add `composer.json` and `.gitignore` update.
2. Generate and commit `composer.lock` via Docker `composer install`.

Done when
- `composer.json` exists at repo root with `type: project`.
- `composer.lock` is committed.
- `/vendor/` is in `.gitignore`.
- `docker run --rm -v "$PWD:/app" -w /app composer:2 composer install --no-interaction` succeeds (install via Docker).

Decisions
- none

### Branch

`refactor/03-composer` — prepared for Driver review; merge locally after approval.

### Handover

<!-- continuous-refactoring:comment -->

Prepared branch for merge (no remote forge).

Branch `refactor/03-composer` (commits `a5e8d44`, `c83d51a` on tip `c83d51a`) delivers the whole ticket.

**Checks (Docker):** `docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 composer install --no-interaction` — passed after last commit.

**Review:** Spec matches plan; no Standards findings.

**Merge:** `git checkout main && git merge --ff-only refactor/03-composer` then set `Status: done` and note the merge commit under `### Merged`.
