# Raise to PHPStan Level 2

Status: done

Search words: PHPStan Level 2, PHPStan

Raise static analysis to PHPStan level 2 on the level chain (unknown class methods on `$this`, etc.), with an empty baseline gating the next raise.

**Merge request will contain:** bump `level` in `phpstan.neon` from 1 to 2, regenerated `phpstan-baseline.neon`, and only fixes needed for a green `vendor/bin/phpstan analyse`. Per AGENTS.md, this run may combine level 2–4 with Rector dead-code and code-quality on one branch when baselines stay empty.

## Comments

### Plan

Combined slice (AGENTS.md larger merge units) on one branch with tickets 12–15 (Rector sets first, then PHPStan 1→4).

What changes
1. `rector.php`: `withPreparedSets(deadCode: true, codeQuality: true)` after existing PHP 8.5 set; `rector process` until dry-run is clean.
2. `phpstan.neon`: raise `level` from 1 to 4 in one step (levels 2–3 verified clean beforehand); keep empty `phpstan-baseline.neon`.

Done when (Docker)
- `vendor/bin/rector process --dry-run` — no changes
- `vendor/bin/phpstan analyse` — OK at level 4, empty baseline
- `phpunit --configuration phpunit.xml.dist` — OK
- `php-cs-fixer check --using-cache=no` — zero fixable files

### Branch `refactor/11-phpstan-safety-net-l2-l4`

Delivers tickets **11, 12, 15** (PHPStan level 1→4) and **13, 14** (Rector dead code + code quality enabled and applied). No Rector source diffs at this codebase size; configuration fulfils the sets.

**Checks (Docker):** rector dry-run — OK; phpstan — OK level 4; phpunit — OK (1 test); php-cs-fixer — OK.

**Merge (after Driver approval):** `git checkout main && git merge --ff-only refactor/11-phpstan-safety-net-l2-l4`; set `Status: done` on tickets 11–15 when merged.

### Merged

Delivered on branch `refactor/11-phpstan-safety-net-l2-l4`, merged into `main` (local ff-only).
