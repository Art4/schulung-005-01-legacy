# Raise to PHPStan Level 2

Status: ready-for-agent

Search words: PHPStan Level 2, PHPStan

Raise static analysis to PHPStan level 2 on the level chain (unknown class methods on `$this`, etc.), with an empty baseline gating the next raise.

**Merge request will contain:** bump `level` in `phpstan.neon` from 1 to 2, regenerated `phpstan-baseline.neon`, and only fixes needed for a green `vendor/bin/phpstan analyse`. Per AGENTS.md, this run may combine level 2–4 with Rector dead-code and code-quality on one branch when baselines stay empty.

## Comments