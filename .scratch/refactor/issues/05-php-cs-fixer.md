# Introduce PHP CS Fixer

Status: done
Blocked by: 03, 02

Search words: PHP CS Fixer, php-cs-fixer

An automatic fixer keeps PHP in one style so later automated rewrites land already styled.

**Merge request will contain:** the `friendsofphp/php-cs-fixer` (or equivalent) dev dependency, a committed config with a pinned preset, rules not yet taken in marked `Not yet:`, green `php-cs-fixer check`, and a CI job once a CI Runner exists. Housekeeping line for the template when present.

## Comments

### Plan

- **What changes and where:** `composer.json` / `composer.lock` add `friendsofphp/php-cs-fixer` dev dependency. New `.php-cs-fixer.dist.php` pins `@PER-CS3x0`, enables proposed extra rules with zero findings, and defers measured rules via `Not yet:` (17 rules, 1–10 files each across 13 `src/**/*.php` files). `.gitignore` ignores `.php-cs-fixer.cache`. One commit per enabled rule runs the fixer only (no hand-edited PHP). No CI job (ticket 01 CI Runner is `wontfix`). No Housekeeping template line (no Housekeeping mechanism in repo).
- **Slices:** (1) dependency + baseline config; (2–18) enable each measured rule smallest-count first (`array_indentation` … `statement_indentation`).
- **Done when:** `docker compose run --rm app php vendor/bin/php-cs-fixer check --config=.php-cs-fixer.dist.php` reports zero fixable files; `docker compose run --rm app sh -c 'find src -name "*.php" -print0 | xargs -0 -n1 php -l'` reports no syntax errors (PHP 8.5 floor).
- **Decisions:** Preset `@PER-CS3x0` on PHP `^8.5` (no trailing-comma override needed). All 17 measured rules fit one reviewable merge request (max 10 files/rule); adoption completes with no `Not yet:` left and no rollout file. Extra rules list taken as pack default autonomously.
- **This merge request:** delivers the whole ticket.

### Prepared for Driver (local, no forge)

Branch `refactor/05-php-cs-fixer` (18 commits from `c492e15` through `949b837`) delivers the whole ticket.

**Checks (Docker):** `php-cs-fixer check` — zero fixable files; `php -l` on all 13 `src/**/*.php` — clean.

**Preset:** `@PER-CS3x0` plus extra rules from the PHP pack (casing, whitespace, PHPDoc form, `no_unused_imports`, `single_quote`, `whitespace_after_comma_in_array`). All measured rules enabled; no `Not yet:` remain.

**Review:** Spec matches plan; style-only diffs, no behaviour change. CI job skipped while CI Runner remains `wontfix`.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/05-php-cs-fixer`, then set `Status: done` and note the merge commit here.

### Merged

Branch `refactor/05-php-cs-fixer` merged into `main` (local ff-only).
