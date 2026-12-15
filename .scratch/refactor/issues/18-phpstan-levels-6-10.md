# Raise to PHPStan Levels 6–10

Status: done
Blocked by: 17

Search words: PHPStan Level 6, PHPStan Level 7, PHPStan Level 8, PHPStan Level 9, PHPStan Level 10, PHPStan

Raise static analysis through PHPStan level 10 after level 5 is fulfilled with an empty baseline. Per AGENTS.md, this Guardrails slice combines levels 6–10 in one merge unit when fixes stay reviewable and checks stay green.

**Merge request will contain:** iterable value types on `Theater\Http\Request` query/form arrays; `level` in `phpstan.neon` raised from 5 to 10; empty `phpstan-baseline.neon` retained.

## Comments

### Plan

- **What changes and where:** `src/Theater/Http/Request.php` — add `array<string, string>` (or `array<string, mixed>` if needed) on `$query`, `$form`, and return types. `phpstan.neon` — set `level: 10` after verifying level 6 fixes clear the iterable-value findings (same four issues at levels 6–10 on the default branch).
- **Slices:** (1) type hints on `Request`; (2) bump PHPStan level 5 → 10.
- **Done when:** `docker compose run --rm app php vendor/bin/phpstan analyse` exits 0 with level 10 and empty baseline; `docker compose run --rm app php vendor/bin/phpunit` green; `docker compose run --rm app php vendor/bin/php-cs-fixer check --config=.php-cs-fixer.dist.php --using-cache=no` reports zero fixable files; `docker compose run --rm app php vendor/bin/rector process --dry-run` clean.
- **Decisions:** Combined multi-level raise follows ticket 11 / AGENTS.md larger merge units; no baseline entries.
- **This merge request:** delivers the whole ticket (levels 6–10).

### Prepared for Driver (local, no forge)

Branch `refactor/18-phpstan-guardrails-l6-l10` delivers the whole ticket (PHPStan levels 6–10).

**Checks (Docker):** `phpstan analyse` — OK at level 10, empty baseline; `phpunit` — OK (1 test); `php-cs-fixer check` — zero fixable files; `rector process --dry-run` — clean.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/18-phpstan-guardrails-l6-l10`; set `Status: done` on ticket 18 and note merge here.

### Merged

Branch `refactor/18-phpstan-guardrails-l6-l10` merged into `main` (local ff-only).
